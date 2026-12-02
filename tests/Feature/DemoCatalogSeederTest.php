<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_catalog_seeds_products_with_photos_and_a_working_admin_login(): void
    {
        Storage::fake('public');
        Bus::fake(); // skip thumbnail generation

        $this->seed([RolesAndPermissionsSeeder::class, CategorySeeder::class]);
        $this->seed(DemoCatalogSeeder::class);

        $expected = count(json_decode((string) file_get_contents(database_path('seeders/demo/products.json')), true));
        $this->assertGreaterThanOrEqual(50, $expected);
        $this->assertSame($expected, Product::query()->where('status', ProductStatus::Published)->count());
        $this->assertSame(0, Product::query()->whereNull('thumbnail_id')->count());

        $product = Product::query()->with('thumbnail')->where('slug', 'playstation-5-controller')->firstOrFail();
        Storage::disk('public')->assertExists($product->thumbnail->relativePath());
        $this->assertSame('GameZone BD', Vendor::query()->find($product->vendor_id)?->name);

        // Re-running does not duplicate anything.
        $this->seed(DemoCatalogSeeder::class);
        $this->assertSame($expected, Product::query()->count());

        $admin = User::query()->where('email', 'admin@admin.com')->firstOrFail();
        $this->assertTrue($admin->hasRole('super-admin'));

        $this->post(route('admin.login.store'), [
            'email' => 'admin@admin.com',
            'password' => DemoCatalogSeeder::DEMO_PASSWORD,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }
}
