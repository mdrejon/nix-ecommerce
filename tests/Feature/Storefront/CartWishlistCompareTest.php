<?php

namespace Tests\Feature\Storefront;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CartWishlistCompareTest extends TestCase
{
    use RefreshDatabase;

    protected Vendor $vendor;

    protected Product $simpleProduct;

    protected Product $variableProduct;

    protected ProductVariation $variation;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->vendor = Vendor::query()->create([
            'name' => 'Gadget Store',
            'slug' => 'gadget-store',
            'email' => 'gadget@example.com',
            'status' => VendorStatus::Active,
        ]);

        $this->simpleProduct = Product::query()->create([
            'vendor_id' => $this->vendor->id,
            'code' => 'CART00000000001',
            'name' => 'Wireless Mouse',
            'slug' => 'wireless-mouse',
            'type' => ProductType::Simple,
            'sku' => 'WM-100',
            'regular_price' => 50,
            'sale_price' => 40,
            'min_price' => 40,
            'max_price' => 40,
            'manage_stock' => true,
            'stock_qty' => 5,
            'max_order_qty' => 4,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $this->variableProduct = Product::query()->create([
            'vendor_id' => null,
            'code' => 'CART00000000002',
            'name' => 'Hoodie',
            'slug' => 'hoodie',
            'type' => ProductType::Variable,
            'sku' => 'HD-001',
            'regular_price' => 100,
            'min_price' => 80,
            'max_price' => 100,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $this->variation = ProductVariation::query()->create([
            'product_id' => $this->variableProduct->id,
            'sku' => 'HD-001-BLK',
            'regular_price' => 100,
            'sale_price' => 80,
            'stock_qty' => 6,
            'stock_status' => StockStatus::InStock,
            'is_active' => true,
        ]);
    }

    public function test_cart_recalculates_prices_enforces_stock_and_merges_on_login(): void
    {
        // Request price tampering is ignored; server price (40) is used
        $this->postJson(route('cart.items.store'), [
            'product_id' => $this->simpleProduct->id,
            'qty' => 2,
            'price' => 0.01,
        ])
            ->assertOk()
            ->assertJsonPath('cart.count', 2)
            ->assertJsonPath('cart.subtotal', 80)
            ->assertJsonPath('cart.groups.0.items.0.unit_price', 40);

        // Exceeding max_order_qty (4) or stock is rejected
        $this->postJson(route('cart.items.store'), [
            'product_id' => $this->simpleProduct->id,
            'qty' => 5,
        ])->assertStatus(422);

        // Variable product requires valid variation
        $this->postJson(route('cart.items.store'), [
            'product_id' => $this->variableProduct->id,
            'qty' => 1,
        ])->assertStatus(422);

        $this->postJson(route('cart.items.store'), [
            'product_id' => $this->variableProduct->id,
            'variation_id' => $this->variation->id,
            'qty' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('cart.count', 3)
            ->assertJsonPath('cart.subtotal', 160);

        // Existing user cart already has 3 units of simpleProduct
        $userCart = Cart::query()->create([
            'user_id' => $this->customer->id,
            'currency' => 'BDT',
            'last_activity_at' => now(),
        ]);
        CartItem::query()->create([
            'cart_id' => $userCart->id,
            'product_id' => $this->simpleProduct->id,
            'vendor_id' => $this->vendor->id,
            'qty' => 3,
        ]);

        // Logging in merges guest cart into user cart (3 + 2 capped at max_order_qty=4, plus variation qty=1)
        $this->post('/login', [
            'email' => $this->customer->email,
            'password' => 'password',
        ])->assertRedirect();

        $this->getJson(route('ajax.cart'))
            ->assertOk()
            ->assertJsonPath('count', 5)
            ->assertJsonCount(2, 'groups');

        $mergedSimple = CartItem::query()
            ->where('cart_id', $userCart->id)
            ->where('product_id', $this->simpleProduct->id)
            ->firstOrFail();
        $this->assertSame(4, $mergedSimple->qty);

        // Price change in catalog updates cart subtotal automatically on read; unpublishing flags item unavailable without deleting
        $this->simpleProduct->update(['sale_price' => 35]);
        $this->getJson(route('ajax.cart'))
            ->assertOk()
            ->assertJsonPath('subtotal', 220);

        $this->simpleProduct->update(['status' => ProductStatus::Draft]);
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Cart')
                ->where('cart.count', 5)
                ->where('cart.subtotal', 80)
            );
    }

    public function test_wishlist_requires_auth_and_compare_limits_to_four_products(): void
    {
        // Guest wishlist toggle redirects to login
        $this->post(route('wishlist.toggle', $this->simpleProduct))
            ->assertRedirect(route('login'));

        // Authenticated customer can toggle wishlist and view /account/wishlist
        $this->actingAs($this->customer)
            ->postJson(route('wishlist.toggle', $this->simpleProduct))
            ->assertOk()
            ->assertJsonPath('wishlisted', true)
            ->assertJsonPath('count', 1);

        $this->actingAs($this->customer)
            ->get(route('account.wishlist.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Account/Wishlist')
                ->has('items.data', 1)
            );

        // Compare session enforces max 4 products
        $extraProducts = [];
        for ($i = 1; $i <= 4; $i++) {
            $extraProducts[] = Product::query()->create([
                'code' => 'CMP00000000000'.$i,
                'name' => 'Compare Item '.$i,
                'slug' => 'compare-item-'.$i,
                'type' => ProductType::Simple,
                'regular_price' => 100 + $i,
                'min_price' => 100 + $i,
                'max_price' => 100 + $i,
                'status' => ProductStatus::Published,
            ]);
        }

        $this->postJson(route('compare.toggle', $this->simpleProduct))->assertOk()->assertJsonPath('count', 1);
        $this->postJson(route('compare.toggle', $extraProducts[0]))->assertOk()->assertJsonPath('count', 2);
        $this->postJson(route('compare.toggle', $extraProducts[1]))->assertOk()->assertJsonPath('count', 3);
        $this->postJson(route('compare.toggle', $extraProducts[2]))->assertOk()->assertJsonPath('count', 4);
        $this->postJson(route('compare.toggle', $extraProducts[3]))->assertStatus(422);

        $this->get(route('compare.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Compare')
                ->has('products', 4)
            );

        $this->deleteJson(route('compare.clear'))->assertOk()->assertJsonPath('count', 0);
    }

    public function test_carts_prune_command_removes_abandoned_guest_carts_only(): void
    {
        $oldGuest = Cart::query()->create([
            'session_id' => 'old-guest-session',
            'currency' => 'BDT',
            'last_activity_at' => now()->subDays(31),
        ]);

        $recentGuest = Cart::query()->create([
            'session_id' => 'recent-guest-session',
            'currency' => 'BDT',
            'last_activity_at' => now()->subDays(5),
        ]);

        $oldUserCart = Cart::query()->create([
            'user_id' => $this->customer->id,
            'currency' => 'BDT',
            'last_activity_at' => now()->subDays(60),
        ]);

        $this->artisan('carts:prune')->assertSuccessful();

        $this->assertDatabaseMissing('carts', ['id' => $oldGuest->id]);
        $this->assertDatabaseHas('carts', ['id' => $recentGuest->id]);
        $this->assertDatabaseHas('carts', ['id' => $oldUserCart->id]);
    }
}
