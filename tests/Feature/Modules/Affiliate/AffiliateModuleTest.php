<?php

namespace Tests\Feature\Modules\Affiliate;

use App\Enums\AffiliateReferralStatus;
use App\Enums\AffiliateStatus;
use App\Enums\OrderStatusType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Enums\WithdrawalMethodType;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wallet;
use App\Models\WithdrawalMethod;
use App\Services\Sales\OrderService;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Affiliate\Models\Affiliate;
use Modules\Affiliate\Models\AffiliateClick;
use Modules\Affiliate\Models\AffiliateReferral;
use Modules\GeoLocale\Models\Country;
use Tests\TestCase;

class AffiliateModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $affiliateUser;

    protected User $buyer;

    protected Vendor $vendor;

    protected Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
        ]);

        PaymentGateway::query()->create([
            'code' => 'cod',
            'name' => 'Cash on Delivery',
            'is_active' => true,
            'supports_refund' => false,
            'sort_order' => 1,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->affiliateUser = User::factory()->create(['name' => 'Promo Partner']);
        $this->affiliateUser->assignRole('customer');

        $this->buyer = User::factory()->create();
        $this->buyer->assignRole('customer');

        $this->vendor = Vendor::query()->create([
            'name' => 'Aff Vendor',
            'slug' => 'aff-vendor',
            'email' => 'affv@example.com',
            'status' => VendorStatus::Active,
        ]);
    }

    public function test_affiliate_signup_click_attribution_completion_payout_and_withdrawal(): void
    {
        // Customer applies for affiliate account
        $this->actingAs($this->affiliateUser)->post(route('account.affiliate.apply'), [
            'code' => 'PROMO10',
        ])->assertRedirect();

        $affiliate = Affiliate::query()->where('user_id', $this->affiliateUser->id)->firstOrFail();
        $this->assertSame(AffiliateStatus::Pending, $affiliate->status);
        $this->assertSame('PROMO10', $affiliate->code);

        // Admin approves affiliate & sets custom 10% rate
        $this->actingAs($this->admin)->post(route('admin.affiliates.approve', $affiliate->id))->assertRedirect();
        $this->actingAs($this->admin)->put(route('admin.affiliates.rate', $affiliate->id), [
            'commission_rate' => 10,
        ])->assertRedirect();

        $this->assertSame(AffiliateStatus::Active, $affiliate->fresh()->status);

        // Storefront visit with ?ref=PROMO10 records click and sets cookie
        $visitResponse = $this->get('/?ref=PROMO10');
        $visitResponse->assertOk();
        $visitResponse->assertCookie('nix_affiliate_ref', 'PROMO10');
        $this->assertSame(1, AffiliateClick::query()->where('affiliate_id', $affiliate->id)->count());

        $product = Product::query()->create([
            'vendor_id' => $this->vendor->id,
            'code' => 'AFF-PROD-1',
            'name' => 'Referral Gadget',
            'slug' => 'referral-gadget',
            'type' => ProductType::Simple,
            'regular_price' => 1000,
            'min_price' => 1000,
            'max_price' => 1000,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'allow_cod' => true,
        ]);

        // Buyer places order carrying the referral cookie
        $this->actingAs($this->buyer)
            ->postJson(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 2])
            ->assertOk();

        $this->actingAs($this->buyer)
            ->withCookie('nix_affiliate_ref', 'PROMO10')
            ->post(route('checkout.store'), [
                'idempotency_key' => (string) Str::uuid(),
                'payment_method' => 'cod',
                'same_as_billing' => true,
                'billing' => [
                    'first_name' => 'Buyer',
                    'last_name' => 'One',
                    'email' => $this->buyer->email,
                    'phone' => '+8801711111111',
                    'address_1' => 'Dhaka',
                    'country_id' => $this->country->id,
                    'zip' => '1207',
                ],
            ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $referral = AffiliateReferral::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame(2000.0, (float) $referral->order_amount);
        $this->assertSame(200.0, (float) $referral->commission); // 10% of 2000
        $this->assertSame(AffiliateReferralStatus::Pending, $referral->status);

        // Self-referral must NOT be attributed
        $this->actingAs($this->affiliateUser)
            ->postJson(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 1])
            ->assertOk();
        $this->actingAs($this->affiliateUser)
            ->withCookie('nix_affiliate_ref', 'PROMO10')
            ->post(route('checkout.store'), [
                'idempotency_key' => (string) Str::uuid(),
                'payment_method' => 'cod',
                'same_as_billing' => true,
                'billing' => [
                    'first_name' => 'Self',
                    'last_name' => 'Buy',
                    'email' => $this->affiliateUser->email,
                    'phone' => '+8801711111112',
                    'address_1' => 'Dhaka',
                    'country_id' => $this->country->id,
                    'zip' => '1207',
                ],
            ])->assertRedirect();
        $selfOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertDatabaseMissing('affiliate_referrals', ['order_id' => $selfOrder->id]);

        // Completing buyer's order pays affiliate commission into user wallet
        $completedStatus = OrderStatus::query()->where('type', OrderStatusType::Completed)->firstOrFail();
        $orderService = app(OrderService::class);
        $orderService->changeOrderStatus($order->fresh(), $completedStatus, $this->admin);

        $this->assertSame(AffiliateReferralStatus::Paid, $referral->fresh()->status);
        $wallet = Wallet::query()->where('owner_type', 'user')->where('owner_id', $this->affiliateUser->id)->firstOrFail();
        $this->assertSame(200.0, (float) $wallet->balance);

        // Affiliate requests 100 withdrawal
        $this->actingAs($this->affiliateUser)->post(route('account.affiliate.methods.store'), [
            'type' => WithdrawalMethodType::Bkash->value,
            'details' => ['number' => '01700001111'],
        ])->assertRedirect();

        $method = WithdrawalMethod::query()
            ->where('owner_type', 'user')
            ->where('owner_id', $this->affiliateUser->id)
            ->firstOrFail();

        $this->actingAs($this->affiliateUser)->post(route('account.affiliate.withdrawals.store'), [
            'withdrawal_method_id' => $method->id,
            'amount' => 100,
        ])->assertRedirect();

        $this->assertSame(100.0, (float) $wallet->fresh()->balance);
        $this->actingAs($this->affiliateUser)->get(route('account.affiliate.index'))->assertOk();
        $this->actingAs($this->buyer)->get(route('admin.affiliates.index'))->assertForbidden();
    }
}
