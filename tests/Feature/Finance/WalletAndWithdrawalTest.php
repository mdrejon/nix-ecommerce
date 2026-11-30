<?php

namespace Tests\Feature\Finance;

use App\Enums\Direction;
use App\Enums\EarningStatus;
use App\Enums\OrderStatusType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Enums\WithdrawalMethodType;
use App\Enums\WithdrawalStatus;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Models\WithdrawalMethod;
use App\Services\Sales\OrderService;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\GeoLocale\Models\Country;
use Tests\TestCase;

class WalletAndWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUser;

    protected User $customer;

    protected Vendor $vendor;

    protected Product $vendorProduct;

    protected Product $inHouseProduct;

    protected Country $country;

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

        $this->vendor = Vendor::query()->create([
            'name' => 'Finance Vendor',
            'slug' => 'finance-vendor',
            'email' => 'fv@example.com',
            'status' => VendorStatus::Active,
            'commission_rate' => 10.0,
        ]);

        $this->vendorUser = User::factory()->create();
        $this->vendorUser->assignRole('vendor');
        DB::table('vendor_user')->insert([
            'vendor_id' => $this->vendor->id,
            'user_id' => $this->vendorUser->id,
            'role' => VendorMemberRole::Owner->value,
        ]);

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
        ]);

        $this->vendorProduct = Product::query()->create([
            'vendor_id' => $this->vendor->id,
            'code' => 'FIN000000000001',
            'name' => 'Vendor Jacket',
            'slug' => 'vendor-jacket',
            'type' => ProductType::Simple,
            'sku' => 'FIN-JK',
            'regular_price' => 1000,
            'min_price' => 1000,
            'max_price' => 1000,
            'manage_stock' => true,
            'stock_qty' => 20,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $this->inHouseProduct = Product::query()->create([
            'vendor_id' => null,
            'code' => 'FIN000000000002',
            'name' => 'In-House Hat',
            'slug' => 'in-house-hat',
            'type' => ProductType::Simple,
            'sku' => 'FIN-HT',
            'regular_price' => 200,
            'min_price' => 200,
            'max_price' => 200,
            'manage_stock' => true,
            'stock_qty' => 20,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_delivery_credits_pending_earnings_and_release_job_is_idempotent(): void
    {
        app(SettingsRepository::class)->set('vendor.earning_hold_days', 7);

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->vendorProduct->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->inHouseProduct->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Rana',
                'phone' => '+8801711111111',
                'address_1' => 'Gulshan',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'bank',
        ])->assertRedirect();

        $order = Order::query()->with('subOrders')->firstOrFail();
        $vendorSub = $order->subOrders->where('vendor_id', $this->vendor->id)->firstOrFail();
        $inHouseSub = $order->subOrders->whereNull('vendor_id')->firstOrFail();

        $processing = OrderStatus::query()->where('type', OrderStatusType::Processing)->firstOrFail();
        $delivered = OrderStatus::query()->where('type', OrderStatusType::Delivered)->firstOrFail();

        $orderService = app(OrderService::class);
        $orderService->changeSubOrderStatus($vendorSub, $processing, $this->admin);
        $orderService->changeSubOrderStatus($vendorSub, $delivered, $this->admin);
        $orderService->changeSubOrderStatus($inHouseSub, $processing, $this->admin);
        $orderService->changeSubOrderStatus($inHouseSub, $delivered, $this->admin);

        // Vendor earning = 1000 - 10% (100) = 900. In-house sub-order gets no wallet credit.
        $wallet = Wallet::query()
            ->where('owner_type', 'vendor')
            ->where('owner_id', $this->vendor->id)
            ->firstOrFail();

        $this->assertSame(900.0, (float) $wallet->pending_balance);
        $this->assertSame(0.0, (float) $wallet->balance);
        $this->assertSame(EarningStatus::Pending, $vendorSub->fresh()->earning_status);
        $this->assertSame(EarningStatus::None, $inHouseSub->fresh()->earning_status);

        // Before 7 days pass, release job does nothing
        $this->artisan('earnings:release')->assertSuccessful();
        $this->assertSame(0.0, (float) $wallet->fresh()->balance);

        // Travel 8 days forward -> release moves pending -> available balance
        $this->travel(8)->days();
        $this->artisan('earnings:release')->assertSuccessful();

        $wallet->refresh();
        $this->assertSame(0.0, (float) $wallet->pending_balance);
        $this->assertSame(900.0, (float) $wallet->balance);
        $this->assertSame(EarningStatus::Released, $vendorSub->fresh()->earning_status);
        $this->assertNotNull($vendorSub->fresh()->earning_released_at);

        // Running release job a second time is strictly idempotent
        $this->artisan('earnings:release')->assertSuccessful();
        $this->assertSame(900.0, (float) $wallet->fresh()->balance);
        $this->assertSame(
            1,
            Transaction::query()->where('vendor_id', $this->vendor->id)->where('type', TransactionType::EarningRelease->value)->count()
        );
    }

    public function test_withdrawals_prevent_overdraft_and_support_approve_reject_and_manual_adjustments(): void
    {
        $settings = app(SettingsRepository::class);
        $settings->set('withdrawal.min_amount', 50);
        $settings->set('withdrawal.fee_type', 'percent');
        $settings->set('withdrawal.fee', 5);

        // Admin credits 500 to vendor wallet manually
        $this->actingAs($this->admin)
            ->post(route('admin.transactions.store'), [
                'vendor_id' => $this->vendor->id,
                'direction' => Direction::Credit->value,
                'amount' => 500,
                'description' => 'Initial bonus credit',
            ])
            ->assertRedirect();

        $wallet = Wallet::query()->where('owner_type', 'vendor')->where('owner_id', $this->vendor->id)->firstOrFail();
        $this->assertSame(500.0, (float) $wallet->balance);

        // Attempting manual debit > balance fails (balance never negative)
        $this->actingAs($this->admin)
            ->post(route('admin.transactions.store'), [
                'vendor_id' => $this->vendor->id,
                'direction' => Direction::Debit->value,
                'amount' => 600,
                'description' => 'Overdraft attempt',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(500.0, (float) $wallet->fresh()->balance);

        // Vendor adds withdrawal method
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.withdrawal.methods.store'), [
                'type' => WithdrawalMethodType::Bkash->value,
                'details' => ['account_number' => '01700000000', 'account_type' => 'personal'],
                'is_default' => true,
            ])
            ->assertRedirect();

        $method = WithdrawalMethod::query()->where('vendor_id', $this->vendor->id)->firstOrFail();

        // Two sequential withdrawal requests at the balance limit (300 + 300 against 500): first succeeds, second rejected
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.withdrawals.store'), [
                'withdrawal_method_id' => $method->id,
                'amount' => 300,
            ])
            ->assertRedirect(route('vendor.withdrawals.index'));

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.withdrawals.store'), [
                'withdrawal_method_id' => $method->id,
                'amount' => 300,
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(200.0, (float) $wallet->fresh()->balance);

        $firstWithdrawal = Withdrawal::query()->where('owner_id', $this->vendor->id)->firstOrFail();
        $this->assertSame(15.0, (float) $firstWithdrawal->fee); // 5% of 300
        $this->assertSame(285.0, (float) $firstWithdrawal->net_amount);

        // Admin approves & marks paid
        $this->actingAs($this->admin)
            ->put(route('admin.withdrawals.update', $firstWithdrawal), [
                'action' => 'paid',
                'payout_reference' => 'BKASH-PAY-01',
                'admin_note' => 'Transferred',
            ])
            ->assertRedirect(route('admin.withdrawals.index'));

        $this->assertSame(WithdrawalStatus::Paid, $firstWithdrawal->fresh()->status);
        $this->assertSame('BKASH-PAY-01', $firstWithdrawal->fresh()->payout_reference);

        // Second request for remaining 200 -> admin rejects -> balance restored to 200 + reversal tx written
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.withdrawals.store'), [
                'withdrawal_method_id' => $method->id,
                'amount' => 200,
            ])
            ->assertRedirect();

        $secondWithdrawal = Withdrawal::query()->latest('id')->firstOrFail();
        $this->assertSame(0.0, (float) $wallet->fresh()->balance);

        $this->actingAs($this->admin)
            ->put(route('admin.withdrawals.update', $secondWithdrawal), [
                'action' => 'reject',
                'admin_note' => 'Invalid bKash number',
            ])
            ->assertRedirect(route('admin.withdrawals.index'));

        $this->assertSame(WithdrawalStatus::Rejected, $secondWithdrawal->fresh()->status);
        $this->assertSame(200.0, (float) $wallet->fresh()->balance);
        $this->assertDatabaseHas('transactions', [
            'vendor_id' => $this->vendor->id,
            'type' => TransactionType::WithdrawalReversal->value,
            'status' => TransactionStatus::Completed->value,
        ]);

        // Vendor transactions & withdrawal pages render
        $this->actingAs($this->vendorUser)
            ->get(route('vendor.transactions.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Transactions/Index')
                ->where('wallet.balance', 200)
            );
    }
}
