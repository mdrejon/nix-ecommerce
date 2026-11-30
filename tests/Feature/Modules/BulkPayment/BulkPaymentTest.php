<?php

namespace Tests\Feature\Modules\BulkPayment;

use App\Enums\OrderStatusType;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\BulkPayment\Database\Seeders\BulkPaymentSeeder;
use Modules\BulkPayment\Notifications\PaymentProofStatusNotification;
use Modules\GeoLocale\Models\Country;
use Tests\TestCase;

class BulkPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected Country $country;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
            BulkPaymentSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
        ]);

        $this->product = Product::query()->create([
            'code' => 'BNK000000000001',
            'name' => 'Office Chair',
            'slug' => 'office-chair',
            'type' => ProductType::Simple,
            'sku' => 'BNK-CH',
            'regular_price' => 1500,
            'min_price' => 1500,
            'max_price' => 1500,
            'manage_stock' => true,
            'stock_qty' => 20,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_proof_upload_and_admin_approve_or_reject_flow(): void
    {
        Storage::fake('local');
        Notification::fake();

        $order = $this->placeBankOrderFor($this->customer);

        // Customer uploads proof
        $proofFile = UploadedFile::fake()->image('receipt.jpg', 400, 400);
        $this->actingAs($this->customer)
            ->post(route('account.orders.payment-proof', $order->number), [
                'reference' => 'BKASH-TRX-9988',
                'proof' => $proofFile,
                'note' => 'Paid from 01700000000',
            ])
            ->assertRedirect();

        $order->refresh();
        $payment = Payment::query()->where('order_id', $order->id)->latest('id')->firstOrFail();

        $this->assertSame('BKASH-TRX-9988', $payment->gateway_reference);
        $this->assertSame('pending', $payment->payload['verification_status']);
        $this->assertSame(1, $order->mediaIn('proof')->count());

        // Admin approves proof -> paid + processing + notification sent
        $this->actingAs($this->admin)
            ->post(route('admin.orders.payment-proof.approve', $order->number))
            ->assertRedirect();

        $order->refresh();
        $payment->refresh();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatusType::Processing, $order->status->type);
        $this->assertSame(PaymentRecordStatus::Succeeded, $payment->status);
        Notification::assertSentTo($this->customer, PaymentProofStatusNotification::class);

        // Reject flow on a second order
        $secondOrder = $this->placeBankOrderFor($this->customer);
        $this->actingAs($this->customer)
            ->post(route('account.orders.payment-proof', $secondOrder->number), [
                'reference' => 'TRX-BAD',
                'proof' => UploadedFile::fake()->image('blurry.png', 200, 200),
            ])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('admin.orders.payment-proof.reject', $secondOrder->number), [
                'reason' => 'Slip amount does not match order total.',
            ])
            ->assertRedirect();

        $secondOrder->refresh();
        $secondPayment = Payment::query()->where('order_id', $secondOrder->id)->latest('id')->firstOrFail();

        $this->assertSame(PaymentStatus::Failed, $secondOrder->payment_status);
        $this->assertSame(PaymentRecordStatus::Failed, $secondPayment->status);
        $this->assertSame('Slip amount does not match order total.', $secondPayment->failure_reason);
    }

    public function test_role_restriction_disable_setting_and_bulk_multi_order_pay(): void
    {
        Storage::fake('local');

        $orderA = $this->placeBankOrderFor($this->customer);
        $orderB = $this->placeBankOrderFor($this->customer);

        $settings = app(SettingsRepository::class);

        // Role restriction blocks 'customer' when restricted to ['vendor']
        $settings->set('order.bulk_payment_user_roles', ['vendor']);

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->get(route('checkout.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('payment_methods', 0));

        $this->actingAs($this->customer)
            ->post(route('account.orders.payment-proof', $orderA->number), [
                'reference' => 'TRX-NOPE',
                'proof' => UploadedFile::fake()->image('slip.jpg'),
            ])
            ->assertForbidden();

        // Restore role and enable bulk_pay_count = 3 -> bulk pay succeeds for both orders
        $settings->set('order.bulk_payment_user_roles', ['customer']);
        $settings->set('order.bulk_pay_count', 3);

        $this->actingAs($this->customer)
            ->post(route('account.orders.bulk-pay'), [
                'order_numbers' => [$orderA->number, $orderB->number],
                'reference' => 'BULK-BANK-777',
                'proof' => UploadedFile::fake()->image('bulk-slip.jpg'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'order_id' => $orderA->id,
            'gateway_reference' => 'BULK-BANK-777',
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $orderB->id,
            'gateway_reference' => 'BULK-BANK-777',
        ]);

        // Disable setting hides gateway completely
        $settings->set('order.disable_bulk_payment', true);
        $this->actingAs($this->customer)
            ->post(route('account.orders.bulk-pay'), [
                'order_numbers' => [$orderA->number],
                'reference' => 'BULK-OFF',
                'proof' => UploadedFile::fake()->image('slip2.jpg'),
            ])
            ->assertForbidden();
    }

    protected function placeBankOrderFor(User $user): Order
    {
        $this->actingAs($user)->post(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($user)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Tarek',
                'email' => $user->email,
                'phone' => '+8801712345678',
                'address_1' => 'Uttara',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'bank',
        ])->assertRedirect();

        return Order::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
    }
}
