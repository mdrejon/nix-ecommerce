<?php

namespace Tests\Feature\Modules\Refund;

use App\Enums\EarningStatus;
use App\Enums\OrderStatusType;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\RefundMethod;
use App\Enums\RefundStatus;
use App\Enums\StockStatus;
use App\Enums\TransactionType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Finance\WalletService;
use Database\Seeders\NotificationSeeder;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Refund\Database\Seeders\RefundReasonSeeder;
use Modules\Refund\Models\Refund;
use Modules\Refund\Models\RefundReason;
use Tests\TestCase;

class RefundModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUserA;

    protected User $vendorUserB;

    protected User $customer;

    protected User $otherCustomer;

    protected Vendor $vendorA;

    protected Vendor $vendorB;

    protected Product $product;

    protected Order $order;

    protected SubOrder $subOrder;

    protected OrderItem $orderItem;

    protected RefundReason $reason;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
            NotificationSeeder::class,
            RefundReasonSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->vendorUserA = User::factory()->create();
        $this->vendorUserA->assignRole('vendor');

        $this->vendorUserB = User::factory()->create();
        $this->vendorUserB->assignRole('vendor');

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->otherCustomer = User::factory()->create();
        $this->otherCustomer->assignRole('customer');

        $this->vendorA = Vendor::query()->create([
            'name' => 'Vendor Alpha',
            'slug' => 'vendor-alpha',
            'email' => 'alpha@example.com',
            'status' => 'active',
            'commission_rate' => 10,
        ]);
        $this->vendorA->users()->attach($this->vendorUserA->id, ['role' => 'owner']);

        $this->vendorB = Vendor::query()->create([
            'name' => 'Vendor Beta',
            'slug' => 'vendor-beta',
            'email' => 'beta@example.com',
            'status' => 'active',
        ]);
        $this->vendorB->users()->attach($this->vendorUserB->id, ['role' => 'owner']);

        $this->product = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'RFD000000000001',
            'name' => 'Mechanical Keyboard',
            'slug' => 'mechanical-keyboard',
            'type' => ProductType::Simple,
            'sku' => 'RFD-KB',
            'regular_price' => 100,
            'min_price' => 100,
            'max_price' => 100,
            'manage_stock' => true,
            'stock_qty' => 8,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'is_refundable' => true,
            'refund_days' => 7,
        ]);

        $delivered = OrderStatus::query()->where('type', OrderStatusType::Delivered->value)->firstOrFail();

        $this->order = Order::query()->create([
            'number' => 'NIX-RFD-0001',
            'user_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'order_status_id' => $delivered->id,
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => 'paypal',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'subtotal' => 200,
            'grand_total' => 200,
            'paid_total' => 200,
            'refunded_total' => 0,
            'placed_at' => now()->subDays(3),
            'paid_at' => now()->subDays(3),
        ]);

        $this->subOrder = SubOrder::query()->create([
            'order_id' => $this->order->id,
            'vendor_id' => $this->vendorA->id,
            'number' => 'NIX-RFD-0001-1',
            'order_status_id' => $delivered->id,
            'subtotal' => 200,
            'grand_total' => 200,
            'commission_total' => 20,
            'vendor_earning' => 180,
            'earning_status' => EarningStatus::Pending,
            'delivered_at' => now()->subDay(),
        ]);

        // Seed vendor's pending earning as credit-on-delivery does
        app(WalletService::class)->holdPending(
            owner: $this->vendorA,
            amount: 180.0,
            type: TransactionType::VendorEarning,
            description: 'Pending earning',
            reference: $this->subOrder,
        );

        $this->orderItem = OrderItem::query()->create([
            'order_id' => $this->order->id,
            'sub_order_id' => $this->subOrder->id,
            'vendor_id' => $this->vendorA->id,
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'sku' => $this->product->sku,
            'qty' => 2,
            'unit_price' => 100,
            'subtotal' => 200,
            'total' => 200,
            'commission_rate' => 10,
            'commission_amount' => 20,
            'is_refundable' => true,
            'refund_until' => now()->addDays(6),
            'refunded_qty' => 0,
        ]);

        $this->reason = RefundReason::query()->firstOrFail();
    }

    public function test_refund_eligibility_guards_enforce_refundable_window_qty_and_ownership(): void
    {
        // Other customer cannot request refund
        $this->actingAs($this->otherCustomer)
            ->post(route('account.refunds.store'), [
                'order_item_id' => $this->orderItem->id,
                'qty' => 1,
                'refund_reason_id' => $this->reason->id,
            ])
            ->assertSessionHasErrors('order_item_id');

        // Quantity above purchased qty rejected
        $this->actingAs($this->customer)
            ->post(route('account.refunds.store'), [
                'order_item_id' => $this->orderItem->id,
                'qty' => 3,
                'refund_reason_id' => $this->reason->id,
            ])
            ->assertSessionHasErrors('qty');

        // Non-refundable item rejected
        $this->orderItem->update(['is_refundable' => false]);
        $this->actingAs($this->customer)
            ->post(route('account.refunds.store'), [
                'order_item_id' => $this->orderItem->id,
                'qty' => 1,
            ])
            ->assertSessionHasErrors('order_item_id');

        // Expired window rejected
        $this->orderItem->update([
            'is_refundable' => true,
            'refund_until' => now()->subMinute(),
        ]);
        $this->actingAs($this->customer)
            ->post(route('account.refunds.store'), [
                'order_item_id' => $this->orderItem->id,
                'qty' => 1,
            ])
            ->assertSessionHasErrors('order_item_id');
    }

    public function test_customer_vendor_and_admin_refund_flow_updates_wallets_commission_stock_and_order(): void
    {
        Storage::fake('public');

        // Customer creates refund request for qty 1 ($100 out of $200)
        $this->actingAs($this->customer)
            ->post(route('account.refunds.store'), [
                'order_item_id' => $this->orderItem->id,
                'qty' => 1,
                'refund_reason_id' => $this->reason->id,
                'details' => 'Keycap arrived cracked.',
                'images' => [UploadedFile::fake()->image('damage.jpg')],
            ])
            ->assertRedirect();

        $refund = Refund::query()->firstOrFail();
        $this->assertSame(RefundStatus::Pending, $refund->status);
        $this->assertEquals(100.0, (float) $refund->amount);
        $this->assertSame(1, $refund->messages()->count());

        // Vendor B isolation check
        $this->actingAs($this->vendorUserB)
            ->post(route('vendor.refunds.respond', $refund->number), ['decision' => 'accept'])
            ->assertForbidden();

        // Other customer isolation check
        $this->actingAs($this->otherCustomer)
            ->get(route('account.refunds.show', $refund->number))
            ->assertForbidden();

        // Duplicate open request exceeding remaining qty (2 - 1 open = 1 left; requesting 2 rejected)
        $this->actingAs($this->customer)
            ->post(route('account.refunds.store'), [
                'order_item_id' => $this->orderItem->id,
                'qty' => 2,
            ])
            ->assertSessionHasErrors('qty');

        // Vendor A accepts -> status moves to VendorAccepted (awaiting admin approval)
        $this->actingAs($this->vendorUserA)
            ->post(route('vendor.refunds.respond', $refund->number), [
                'decision' => 'accept',
                'note' => 'Approved from vendor side.',
            ])
            ->assertRedirect();

        $refund->refresh();
        $this->assertSame(RefundStatus::VendorAccepted, $refund->status);

        // Admin settles via Wallet with restock = true
        $this->actingAs($this->admin)
            ->put(route('admin.refunds.update', $refund->number), [
                'status' => RefundStatus::Accepted->value,
                'refund_method' => RefundMethod::Wallet->value,
                'restock' => true,
                'note' => 'Refunded to customer wallet and restocked.',
            ])
            ->assertRedirect();

        $refund->refresh();
        $this->orderItem->refresh();
        $this->order->refresh();
        $this->subOrder->refresh();
        $this->product->refresh();

        $this->assertSame(RefundStatus::Refunded, $refund->status);
        $this->assertSame(RefundMethod::Wallet, $refund->refund_method);
        $this->assertTrue($refund->restock);
        $this->assertSame(1, $this->orderItem->refunded_qty);
        $this->assertSame(9, $this->product->stock_qty);
        $this->assertEquals(100.0, (float) $this->order->refunded_total);
        $this->assertSame(PaymentStatus::PartiallyRefunded, $this->order->payment_status);

        // Commission share (10) reversed, vendor earning reduced by 90
        $this->assertEquals(10.0, (float) $this->subOrder->commission_total);
        $this->assertEquals(90.0, (float) $this->subOrder->vendor_earning);

        // Customer wallet credited $100, vendor wallet pending debited $90
        $customerWallet = app(WalletService::class)->walletFor($this->customer);
        $vendorWallet = app(WalletService::class)->walletFor($this->vendorA);

        $this->assertEquals(100.0, (float) $customerWallet->balance);
        $this->assertEquals(90.0, (float) $vendorWallet->pending_balance);
        $this->assertEquals(0.0, (float) $vendorWallet->balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $vendorWallet->id,
            'type' => TransactionType::RefundDebit->value,
            'amount' => 90.0,
        ]);
        $this->assertSame(1, Transaction::query()->where('wallet_id', $customerWallet->id)->where('type', TransactionType::Refund->value)->count());
    }

    public function test_admin_can_process_original_gateway_refund(): void
    {
        PaymentGateway::query()->create([
            'code' => 'paypal',
            'name' => 'PayPal',
            'module' => 'Paypal',
            'is_active' => true,
            'is_sandbox' => true,
            'credentials' => [
                'client_id' => 'pp_client',
                'client_secret' => 'pp_secret',
            ],
            'sort_order' => 4,
        ]);

        $payment = Payment::query()->create([
            'order_id' => $this->order->id,
            'gateway' => 'paypal',
            'gateway_reference' => 'PP-ORD-1',
            'amount' => 200,
            'currency' => 'USD',
            'amount_charged' => 200,
            'status' => PaymentRecordStatus::Succeeded,
            'payload' => ['capture_id' => 'CAP-REFUND-TEST'],
            'paid_at' => now()->subDays(3),
        ]);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'tok'], 200),
            'https://api-m.sandbox.paypal.com/v2/payments/captures/CAP-REFUND-TEST/refund' => Http::response([
                'id' => 'PP-REF-ORIG',
                'status' => 'COMPLETED',
            ], 201),
        ]);

        $this->actingAs($this->customer)
            ->post(route('account.refunds.store'), [
                'order_item_id' => $this->orderItem->id,
                'qty' => 2,
                'refund_reason_id' => $this->reason->id,
                'details' => 'Full refund to PayPal.',
            ])
            ->assertRedirect();

        $refund = Refund::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.refunds.update', $refund->number), [
                'status' => RefundStatus::Refunded->value,
                'refund_method' => RefundMethod::Original->value,
                'restock' => false,
            ])
            ->assertRedirect();

        $this->order->refresh();
        $payment->refresh();
        $this->assertSame(PaymentStatus::Refunded, $this->order->payment_status);
        $this->assertSame(PaymentRecordStatus::Refunded, $payment->status);
        $this->assertEquals(200.0, (float) $this->order->refunded_total);
        $this->assertEquals(0.0, (float) app(WalletService::class)->walletFor($this->customer)->balance);
    }
}
