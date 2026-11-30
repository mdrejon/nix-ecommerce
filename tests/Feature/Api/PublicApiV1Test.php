<?php

namespace Tests\Feature\Api;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\UserStatus;
use App\Enums\VendorStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\GeoLocale\Models\Country;
use Tests\TestCase;

class PublicApiV1Test extends TestCase
{
    use RefreshDatabase;

    protected User $userA;

    protected User $userB;

    protected Vendor $vendor;

    protected Category $category;

    protected Product $product;

    protected Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(OrderStatusSeeder::class);

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'is_active' => true,
        ]);

        $this->userA = User::factory()->create([
            'email' => 'api-a@example.test',
            'password' => bcrypt('Password123!'),
        ]);
        $this->userA->assignRole('customer');

        $this->userB = User::factory()->create([
            'email' => 'api-b@example.test',
            'password' => bcrypt('Password123!'),
        ]);
        $this->userB->assignRole('customer');

        $this->vendor = Vendor::query()->create([
            'name' => 'API Shop',
            'status' => VendorStatus::Active,
        ]);

        $this->category = Category::query()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
        ]);

        $this->product = Product::query()->create([
            'vendor_id' => $this->vendor->id,
            'code' => 'PRD-MOUSE-1',
            'name' => 'Wireless Mouse Pro',
            'slug' => 'wireless-mouse-pro',
            'type' => ProductType::Simple,
            'regular_price' => 1200,
            'manage_stock' => true,
            'stock_qty' => 25,
            'status' => ProductStatus::Published,
        ]);
        $this->product->categories()->attach($this->category->id, ['is_primary' => true]);
    }

    public function test_api_disabled_returns_404_and_auth_rate_limit_ownership_work_across_v1_endpoints(): void
    {
        // 1. Disabled by default -> 404
        $this->getJson('/api/v1/categories')->assertNotFound();

        $settings = app(SettingsRepository::class);
        $settings->set('api.enabled', true);
        $settings->set('api.rate_limit', 60);

        // 2. Unauthenticated protected endpoints -> 401
        $this->getJson('/api/v1/cart')->assertUnauthorized();
        $this->getJson('/api/v1/orders')->assertUnauthorized();
        $this->getJson('/api/v1/account/profile')->assertUnauthorized();
        $this->postJson('/api/v1/checkout', [])->assertUnauthorized();

        // 3. Banned user cannot obtain token; valid user obtains Bearer token
        $banned = User::factory()->create([
            'email' => 'banned@example.test',
            'password' => bcrypt('Password123!'),
            'status' => UserStatus::Banned,
        ]);
        $this->postJson('/api/v1/auth/token', [
            'email' => $banned->email,
            'password' => 'Password123!',
        ])->assertStatus(422);

        $tokenResponse = $this->postJson('/api/v1/auth/token', [
            'email' => $this->userA->email,
            'password' => 'Password123!',
            'device_name' => 'Android App',
        ])->assertCreated()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'email']]);

        $tokenA = $tokenResponse->json('token');
        $tokenB = $this->userB->createToken('iOS App')->plainTextToken;

        // 4. Public catalog endpoints
        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'electronics');

        $this->getJson('/api/v1/products?keyword=Mouse')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'wireless-mouse-pro');

        $this->getJson('/api/v1/products/wireless-mouse-pro')
            ->assertOk()
            ->assertJsonPath('data.name', 'Wireless Mouse Pro');

        // 5. Account profile & addresses CRUD + cross-user ownership
        $this->withToken($tokenA)
            ->putJson('/api/v1/account/profile', ['name' => 'API User A Updated'])
            ->assertOk()
            ->assertJsonPath('data.name', 'API User A Updated');

        $addressRes = $this->withToken($tokenA)
            ->postJson('/api/v1/account/addresses', [
                'first_name' => 'Ahsan',
                'phone' => '01711111111',
                'address_1' => 'Road 12, Banani',
                'country_id' => $this->country->id,
                'is_default_shipping' => true,
            ])
            ->assertCreated();
        $addressId = $addressRes->json('data.id');

        auth()->forgetGuards();
        $this->withToken($tokenB)
            ->putJson("/api/v1/account/addresses/{$addressId}", [
                'first_name' => 'Hijack',
                'phone' => '01800000000',
                'address_1' => 'Stolen',
                'country_id' => $this->country->id,
            ])
            ->assertForbidden();

        auth()->forgetGuards();
        $this->withToken($tokenB)
            ->deleteJson("/api/v1/account/addresses/{$addressId}")
            ->assertForbidden();

        // 6. Cart operations + ownership
        auth()->forgetGuards();
        $cartAdd = $this->withToken($tokenA)
            ->postJson('/api/v1/cart/items', [
                'product_id' => $this->product->id,
                'qty' => 2,
            ])
            ->assertCreated()
            ->assertJsonPath('data.count', 2);
        $cartItemId = $cartAdd->json('item_id');

        auth()->forgetGuards();
        $this->withToken($tokenB)
            ->patchJson("/api/v1/cart/items/{$cartItemId}", ['qty' => 5])
            ->assertForbidden();

        auth()->forgetGuards();
        $this->withToken($tokenB)
            ->deleteJson("/api/v1/cart/items/{$cartItemId}")
            ->assertForbidden();

        // 7. Checkout (rejects unsupported online gateway; succeeds on COD) + Order ownership
        auth()->forgetGuards();
        $this->withToken($tokenA)
            ->postJson('/api/v1/checkout', [
                'idempotency_key' => (string) Str::uuid(),
                'billing_address_id' => $addressId,
                'same_as_billing' => true,
                'payment_method' => 'stripe',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['payment_method']);

        $orderRes = $this->withToken($tokenA)
            ->postJson('/api/v1/checkout', [
                'idempotency_key' => 'mob-idem-001',
                'billing_address_id' => $addressId,
                'same_as_billing' => true,
                'payment_method' => 'cod',
            ])
            ->assertCreated();
        $orderNumber = $orderRes->json('data.number');

        $this->withToken($tokenA)
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($tokenA)
            ->getJson("/api/v1/orders/{$orderNumber}")
            ->assertOk()
            ->assertJsonPath('data.number', $orderNumber);

        auth()->forgetGuards();
        $this->withToken($tokenB)
            ->getJson("/api/v1/orders/{$orderNumber}")
            ->assertForbidden();

        // 8. Token revocation
        auth()->forgetGuards();
        $this->withToken($tokenA)
            ->deleteJson('/api/v1/auth/token')
            ->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $this->userA->id,
            'name' => 'Android App',
        ]);

        // 9. Dynamic rate limit from settings api.rate_limit
        auth()->forgetGuards();
        $settings->set('api.rate_limit', 2);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->getJson('/api/v1/categories')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->getJson('/api/v1/categories')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->getJson('/api/v1/categories')->assertStatus(429);
    }
}
