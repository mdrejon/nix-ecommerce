<?php

namespace Tests\Feature\Marketing;

use App\Enums\CouponScope;
use App\Enums\DiscountType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Marketing\CouponService;
use App\Services\Storefront\CartService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUser;

    protected User $otherVendorUser;

    protected User $customer;

    protected Vendor $vendorA;

    protected Vendor $vendorB;

    protected Category $catA;

    protected Product $productA1;

    protected Product $productA2;

    protected Product $productB1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->vendorUser = User::factory()->create();
        $this->vendorUser->assignRole('vendor');
        $this->vendorA = Vendor::query()->create([
            'name' => 'Vendor Alpha',
            'slug' => 'vendor-alpha',
            'email' => 'alpha@example.com',
            'status' => VendorStatus::Active,
        ]);
        DB::table('vendor_user')->insert([
            'vendor_id' => $this->vendorA->id,
            'user_id' => $this->vendorUser->id,
            'role' => 'owner',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->otherVendorUser = User::factory()->create();
        $this->otherVendorUser->assignRole('vendor');
        $this->vendorB = Vendor::query()->create([
            'name' => 'Vendor Beta',
            'slug' => 'vendor-beta',
            'email' => 'beta@example.com',
            'status' => VendorStatus::Active,
        ]);
        DB::table('vendor_user')->insert([
            'vendor_id' => $this->vendorB->id,
            'user_id' => $this->otherVendorUser->id,
            'role' => 'owner',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->catA = Category::query()->create([
            'name' => 'Fashion',
            'slug' => 'fashion',
            'is_active' => true,
        ]);

        $this->productA1 = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'CPN000000000001',
            'name' => 'Alpha Shirt 1',
            'slug' => 'alpha-shirt-1',
            'type' => ProductType::Simple,
            'regular_price' => 33.33,
            'min_price' => 33.33,
            'max_price' => 33.33,
            'manage_stock' => true,
            'stock_qty' => 20,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
        $this->productA1->categories()->attach($this->catA->id, ['is_primary' => true]);

        $this->productA2 = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'CPN000000000002',
            'name' => 'Alpha Shirt 2',
            'slug' => 'alpha-shirt-2',
            'type' => ProductType::Simple,
            'regular_price' => 33.33,
            'min_price' => 33.33,
            'max_price' => 33.33,
            'manage_stock' => true,
            'stock_qty' => 20,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
        $this->productA2->categories()->attach($this->catA->id, ['is_primary' => true]);

        $this->productB1 = Product::query()->create([
            'vendor_id' => $this->vendorB->id,
            'code' => 'CPN000000000003',
            'name' => 'Beta Shoes',
            'slug' => 'beta-shoes',
            'type' => ProductType::Simple,
            'regular_price' => 100.00,
            'min_price' => 100.00,
            'max_price' => 100.00,
            'manage_stock' => true,
            'stock_qty' => 20,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_proportional_discount_distribution_and_validation_rules(): void
    {
        $cart = Cart::query()->create([
            'user_id' => $this->customer->id,
            'currency' => 'BDT',
            'last_activity_at' => now(),
        ]);

        $cartService = app(CartService::class);
        $cartService->add($this->productA1, qty: 1, cart: $cart);
        $cartService->add($this->productA2, qty: 1, cart: $cart);
        $cartService->add($this->productB1, qty: 1, cart: $cart);

        $summary = $cartService->summary($cart);
        $couponService = app(CouponService::class);

        // Fixed $10 discount restricted to vendor A's two 33.33 items -> 5.00 + 5.00 exact split
        $vendorCoupon = Coupon::query()->create([
            'vendor_id' => $this->vendorA->id,
            'name' => 'Vendor A Ten',
            'code' => 'ALPHATEN',
            'discount_type' => DiscountType::Fixed,
            'discount_amount' => 10.00,
            'min_spend' => 50.00,
            'usage_limit' => 5,
            'usage_limit_per_user' => 1,
            'applies_to' => CouponScope::All,
            'is_active' => true,
        ]);

        $res = $couponService->validate('alphaten', $cart, $summary, $this->customer);
        $this->assertSame(10.0, $res['discount']);
        $this->assertCount(2, $res['line_discounts']);
        $this->assertSame(10.0, round(array_sum($res['line_discounts']), 2));

        // 3 equal items (33.33 + 33.33 + 100.00) with $10 fixed across all -> remainder on last line
        $platformCoupon = Coupon::query()->create([
            'name' => 'Flat 10.01',
            'code' => 'FLAT10',
            'discount_type' => DiscountType::Fixed,
            'discount_amount' => 10.01,
            'applies_to' => CouponScope::All,
            'is_active' => true,
        ]);
        $dist = $couponService->distributeDiscount($platformCoupon, [
            ['id' => 1, 'line_total' => 33.33],
            ['id' => 2, 'line_total' => 33.33],
            ['id' => 3, 'line_total' => 33.34],
        ]);
        $this->assertSame(10.01, $dist['discount']);
        $this->assertSame(3.34, $dist['line_discounts'][1]);
        $this->assertSame(3.34, $dist['line_discounts'][2]);
        $this->assertSame(3.33, $dist['line_discounts'][3]);

        // Percentage coupon capped by max_discount_amount
        $pctCoupon = Coupon::query()->create([
            'name' => '50% Cap 15',
            'code' => 'PCT50',
            'discount_type' => DiscountType::Percentage,
            'discount_amount' => 50,
            'max_discount_amount' => 15,
            'applies_to' => CouponScope::All,
            'is_active' => true,
        ]);
        $pctRes = $couponService->validate('PCT50', $cart, $summary, $this->customer);
        $this->assertSame(15.0, $pctRes['discount']);

        // Min spend failure on eligible lines
        $vendorCoupon->update(['min_spend' => 999]);
        $this->expectException(ValidationException::class);
        $couponService->validate('ALPHATEN', $cart, $summary, $this->customer);
    }

    public function test_coupon_date_usage_limits_multiplicity_and_cart_endpoints(): void
    {
        Setting::query()->updateOrCreate(
            ['group' => 'coupon', 'key' => 'allow_multiple'],
            ['value' => '1', 'type' => 'boolean']
        );

        $this->actingAs($this->customer)
            ->postJson(route('cart.items.store'), ['product_id' => $this->productA1->id, 'qty' => 2])
            ->assertOk();
        $this->actingAs($this->customer)
            ->postJson(route('cart.items.store'), ['product_id' => $this->productB1->id, 'qty' => 1])
            ->assertOk();

        // Expired coupon rejected
        Coupon::query()->create([
            'name' => 'Old',
            'code' => 'OLD50',
            'discount_type' => DiscountType::Fixed,
            'discount_amount' => 10,
            'ends_at' => now()->subDay(),
            'applies_to' => CouponScope::All,
            'is_active' => true,
        ]);

        $this->actingAs($this->customer)
            ->postJson(route('cart.coupons.store'), ['code' => 'OLD50'])
            ->assertStatus(422);

        // Apply platform + vendor coupon together
        Coupon::query()->create([
            'name' => 'Site 5',
            'code' => 'SITE5',
            'discount_type' => DiscountType::Fixed,
            'discount_amount' => 5,
            'applies_to' => CouponScope::All,
            'is_active' => true,
        ]);

        Coupon::query()->create([
            'vendor_id' => $this->vendorA->id,
            'name' => 'Vendor A 10',
            'code' => 'VA10',
            'discount_type' => DiscountType::Fixed,
            'discount_amount' => 10,
            'applies_to' => CouponScope::All,
            'is_active' => true,
            'allow_free_shipping' => true,
        ]);

        $this->actingAs($this->customer)
            ->postJson(route('cart.coupons.store'), ['code' => 'SITE5'])
            ->assertOk()
            ->assertJsonPath('cart.discount', 5);

        $this->actingAs($this->customer)
            ->postJson(route('cart.coupons.store'), ['code' => 'VA10'])
            ->assertOk()
            ->assertJsonPath('cart.discount', 15)
            ->assertJsonPath('cart.free_shipping_vendor_ids.0', $this->vendorA->id);

        // Second platform coupon rejected
        Coupon::query()->create([
            'name' => 'Site 2',
            'code' => 'SITE2',
            'discount_type' => DiscountType::Fixed,
            'discount_amount' => 2,
            'applies_to' => CouponScope::All,
            'is_active' => true,
        ]);

        $this->actingAs($this->customer)
            ->postJson(route('cart.coupons.store'), ['code' => 'SITE2'])
            ->assertStatus(422);

        $this->actingAs($this->customer)
            ->deleteJson(route('cart.coupons.destroy', 'SITE5'))
            ->assertOk()
            ->assertJsonPath('cart.discount', 10);

        // Public coupons page shows active public coupons
        $this->get(route('coupons.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Coupons')
                ->has('coupons.data', 3)
            );
    }

    public function test_admin_vendor_coupon_crud_isolation_and_redeems_report(): void
    {
        // Admin creates category-scoped coupon
        $this->actingAs($this->admin)
            ->post(route('admin.coupons.store'), [
                'name' => 'Fashion 20',
                'code' => 'FASHION20',
                'discount_type' => DiscountType::Percentage->value,
                'discount_amount' => 20,
                'applies_to' => CouponScope::Categories->value,
                'category_ids' => [$this->catA->id],
                'is_active' => true,
                'is_public' => true,
            ])
            ->assertRedirect(route('admin.coupons.index'));

        // Vendor A creates coupon limited to own products, cannot attach Vendor B's product
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.coupons.store'), [
                'name' => 'Illegal Cross Vendor',
                'code' => 'BADCOUPON',
                'discount_type' => DiscountType::Fixed->value,
                'discount_amount' => 5,
                'applies_to' => CouponScope::Products->value,
                'product_ids' => [$this->productB1->id],
                'is_active' => true,
            ])
            ->assertSessionHasErrors('product_ids.0');

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.coupons.store'), [
                'name' => 'Alpha Own',
                'code' => 'ALPHAOWN',
                'discount_type' => DiscountType::Fixed->value,
                'discount_amount' => 5,
                'applies_to' => CouponScope::Products->value,
                'product_ids' => [$this->productA1->id],
                'is_active' => true,
            ])
            ->assertRedirect(route('vendor.coupons.index'));

        $alphaCoupon = Coupon::query()->where('code', 'ALPHAOWN')->firstOrFail();

        // Vendor B cannot edit Vendor A's coupon
        $this->actingAs($this->otherVendorUser)
            ->get(route('vendor.coupons.edit', $alphaCoupon))
            ->assertForbidden();

        // Admin redeems report renders cleanly
        $statusId = DB::table('order_statuses')->insertGetId([
            'name' => 'Pending',
            'slug' => 'pending',
            'type' => 'pending',
            'color' => '#ffc107',
            'is_default' => true,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $orderId = DB::table('orders')->insertGetId([
            'number' => 'ORD-2026-0001',
            'user_id' => $this->customer->id,
            'order_status_id' => $statusId,
            'payment_status' => 'unpaid',
            'currency' => 'BDT',
            'exchange_rate' => 1,
            'subtotal' => 50,
            'grand_total' => 45,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'idempotency_key' => 'test-key-1',
            'placed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        CouponRedemption::query()->create([
            'coupon_id' => $alphaCoupon->id,
            'user_id' => $this->customer->id,
            'order_id' => $orderId,
            'discount_amount' => 5.00,
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.coupon-redeems.index', ['search' => 'ALPHAOWN']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Coupons/Redeems')
                ->has('redemptions.data', 1)
                ->where('redemptions.data.0.coupon_code', 'ALPHAOWN')
            );
    }
}
