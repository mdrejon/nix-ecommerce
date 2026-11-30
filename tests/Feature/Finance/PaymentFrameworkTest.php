<?php

namespace Tests\Feature\Finance;

use App\Enums\OrderStatusType;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Events\Payments\PaymentSucceeded;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductDownload;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\GeoLocale\Models\Country;
use Modules\MediaManager\Models\Media;
use Tests\Fakes\FakeGateway;
use Tests\TestCase;

class PaymentFrameworkTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected Country $country;

    protected FakeGateway $fakeGateway;

    protected Product $digitalProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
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

        $this->fakeGateway = new FakeGateway;
        app(PaymentManager::class)->register($this->fakeGateway, 'FakeModule');

        $media = Media::query()->create([
            'disk' => 'local',
            'directory' => 'downloads',
            'filename' => 'ebook.pdf',
            'original_name' => 'ebook.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size' => 1024,
        ]);

        $this->digitalProduct = Product::query()->create([
            'code' => 'DIGI00000000001',
            'name' => 'Laravel Guide PDF',
            'slug' => 'laravel-guide-pdf',
            'type' => ProductType::Simple,
            'is_virtual' => true,
            'is_downloadable' => true,
            'download_limit' => 5,
            'download_expiry_days' => 30,
            'sku' => 'DIG-01',
            'regular_price' => 250,
            'min_price' => 250,
            'max_price' => 250,
            'manage_stock' => true,
            'stock_qty' => 50,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        ProductDownload::query()->create([
            'product_id' => $this->digitalProduct->id,
            'name' => 'Full Ebook PDF',
            'media_id' => $media->id,
        ]);
    }

    public function test_admin_can_configure_payment_gateway_with_encrypted_credentials_and_masking(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.payment-gateways.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/PaymentGateways/Index')
                ->where('gateways', fn ($gateways): bool => collect($gateways)->contains('code', 'fake'))
            );

        $this->actingAs($this->admin)
            ->put(route('admin.payment-gateways.update', 'fake'), [
                'name' => 'Fake Gateway Live',
                'is_active' => true,
                'is_sandbox' => true,
                'credentials' => [
                    'public_key' => 'pk_test_123',
                    'webhook_secret' => 'whsec_super_secret',
                ],
                'min_amount' => 100,
                'max_amount' => 5000,
                'allowed_roles' => ['customer'],
                'sort_order' => 1,
            ])
            ->assertRedirect();

        // Raw DB value must be encrypted (not plaintext JSON)
        $raw = (string) DB::table('payment_gateways')->where('code', 'fake')->value('credentials');
        $this->assertStringNotContainsString('whsec_super_secret', $raw);

        // Decrypted via model matches, while Inertia response masks password fields
        $model = PaymentGateway::query()->where('code', 'fake')->firstOrFail();
        $this->assertSame('whsec_super_secret', $model->credentials['webhook_secret']);

        $this->actingAs($this->admin)
            ->get(route('admin.payment-gateways.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('gateways', function ($gateways): bool {
                    $fake = collect($gateways)->firstWhere('code', 'fake');

                    return $fake !== null
                        && ($fake['credentials']['public_key'] ?? null) === 'pk_test_123'
                        && ($fake['credentials']['webhook_secret'] ?? null) === '********';
                })
            );

        // Re-saving with '********' preserves existing secret
        $this->actingAs($this->admin)
            ->put(route('admin.payment-gateways.update', 'fake'), [
                'name' => 'Fake Gateway Live',
                'is_active' => true,
                'is_sandbox' => false,
                'credentials' => [
                    'public_key' => 'pk_live_456',
                    'webhook_secret' => '********',
                ],
                'sort_order' => 2,
            ])
            ->assertRedirect();

        $freshCreds = $model->fresh()->credentials;
        $this->assertSame('pk_live_456', $freshCreds['public_key']);
        $this->assertSame('whsec_super_secret', $freshCreds['webhook_secret']);
    }

    public function test_fake_gateway_end_to_end_initiate_callback_paid_and_download_permissions(): void
    {
        Event::fake([PaymentSucceeded::class]);

        PaymentGateway::query()->create([
            'code' => 'fake',
            'name' => 'Fake Test Gateway',
            'is_active' => true,
            'is_sandbox' => true,
            'credentials' => ['public_key' => 'pk', 'webhook_secret' => 'sec'],
            'min_amount' => 50,
            'max_amount' => 1000,
            'allowed_roles' => ['customer'],
            'sort_order' => 1,
        ]);

        // Add digital product to cart and verify gateway listed on checkout
        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->digitalProduct->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->get(route('checkout.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('payment_methods.0.code', 'fake')
            );

        // Place order via checkout -> redirects to FakeGateway hosted URL
        $checkoutRes = $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Nadia',
                'email' => $this->customer->email,
                'phone' => '+8801700000000',
                'address_1' => 'Banani',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'fake',
        ]);

        $order = Order::query()->firstOrFail();
        $expectedRef = 'FAKE-REF-'.$order->number;

        $checkoutRes->assertRedirect('https://fake-gateway.test/pay?ref='.$expectedRef);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);

        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame(PaymentRecordStatus::Pending, $payment->status);
        $this->assertSame($expectedRef, $payment->gateway_reference);

        // Customer returns via callback URL -> order marked paid, status processing, download permissions granted
        $this->actingAs($this->customer)
            ->get(route('payment.callback', ['gateway' => 'fake', 'ref' => $expectedRef, 'status' => 'success']))
            ->assertRedirect(route('checkout.success', $order->number));

        $order->refresh();
        $payment->refresh();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(250.0, (float) $order->paid_total);
        $this->assertSame(OrderStatusType::Processing, $order->status->type);
        $this->assertSame(PaymentRecordStatus::Succeeded, $payment->status);

        $this->assertDatabaseHas('download_permissions', [
            'user_id' => $this->customer->id,
            'downloads_remaining' => 5,
        ]);

        Event::assertDispatched(PaymentSucceeded::class);
    }

    public function test_webhook_signature_validation_retry_and_role_amount_eligibility(): void
    {
        PaymentGateway::query()->create([
            'code' => 'fake',
            'name' => 'Fake Test Gateway',
            'is_active' => true,
            'is_sandbox' => true,
            'credentials' => ['webhook_secret' => 'whsec_real'],
            'min_amount' => 100,
            'max_amount' => 500,
            'allowed_roles' => ['customer'],
            'sort_order' => 1,
        ]);

        // Admin user does not match allowed_roles: ['customer']
        $manager = app(PaymentManager::class);
        $this->assertCount(1, $manager->availableForAmount(250.0, $this->customer));
        $this->assertCount(0, $manager->availableForAmount(50.0, $this->customer));
        $this->assertCount(0, $manager->availableForAmount(250.0, $this->admin));

        // Add item and place order
        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->digitalProduct->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Nadia',
                'phone' => '+8801700000000',
                'address_1' => 'Banani',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'fake',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        // Retry initiates a fresh payment while unpaid
        $this->actingAs($this->customer)
            ->get(route('payment.retry', $order->number))
            ->assertRedirect('https://fake-gateway.test/pay?ref=FAKE-REF-'.$order->number);

        $this->assertSame(2, Payment::query()->where('order_id', $order->id)->count());

        // Bad webhook signature -> 400
        $this->postJson(route('payment.webhook', 'fake'), [
            'reference' => 'FAKE-REF-'.$order->number,
            'order_number' => $order->number,
        ], ['X-Fake-Signature' => 'invalid-sig'])
            ->assertStatus(400);

        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);

        // Valid webhook signature -> 200 & marks paid
        $this->postJson(route('payment.webhook', 'fake'), [
            'reference' => 'FAKE-REF-'.$order->number,
            'order_number' => $order->number,
        ], ['X-Fake-Signature' => 'whsec_real'])
            ->assertOk()
            ->assertJsonPath('received', true);

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }
}
