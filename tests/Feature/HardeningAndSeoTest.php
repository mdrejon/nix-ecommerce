<?php

namespace Tests\Feature;

use App\Enums\OrderStatusType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\VendorStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;
use ZipArchive;

class HardeningAndSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_route_audit_and_security_headers_pass(): void
    {
        $this->artisan('security:audit-routes')->assertExitCode(0);

        $response = $this->get(route('home'))->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_no_lazy_loading_violations_and_seo_metadata_present_on_core_storefront_and_order_pages(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(OrderStatusSeeder::class);

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $vendor = Vendor::query()->create([
            'name' => 'SEO Vendor',
            'slug' => 'seo-vendor',
            'status' => VendorStatus::Active,
        ]);

        $category = Category::query()->create([
            'name' => 'Gadgets',
            'slug' => 'gadgets',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'code' => 'PRD-SEO-1',
            'name' => 'Smart Watch X',
            'slug' => 'smart-watch-x',
            'short_description' => '<p>Feature packed smartwatch</p>',
            'type' => ProductType::Simple,
            'regular_price' => 4500,
            'manage_stock' => true,
            'stock_qty' => 15,
            'status' => ProductStatus::Published,
        ]);
        $product->categories()->attach($category->id, ['is_primary' => true]);

        $pendingStatus = OrderStatus::query()->where('type', OrderStatusType::Pending)->firstOrFail();

        $order = Order::query()->create([
            'number' => 'ORD-HARDEN-1',
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_status_id' => $pendingStatus->id,
            'currency' => 'BDT',
            'subtotal' => 4500,
            'grand_total' => 4500,
            'payment_method' => 'cod',
            'placed_at' => now(),
        ]);

        $subOrder = SubOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'number' => 'ORD-HARDEN-1-1',
            'order_status_id' => $pendingStatus->id,
            'subtotal' => 4500,
            'grand_total' => 4500,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'sub_order_id' => $subOrder->id,
            'vendor_id' => $vendor->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 1,
            'unit_price' => 4500,
            'subtotal' => 4500,
            'total' => 4500,
        ]);

        Model::preventLazyLoading(true);

        try {
            $this->get(route('home'))
                ->assertOk()
                ->assertSee('rel="canonical"', false)
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->has('settings.seo.canonical')
                    ->where('settings.seo.organization_json_ld.@type', 'Organization')
                );

            $this->get(route('search.products', ['keyword' => 'Watch']))->assertOk();

            $this->get(route('products.show', $product->slug))
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->where('seo.canonical', route('products.show', $product->slug))
                    ->where('seo.json_ld.@type', 'Product')
                    ->where('seo.breadcrumb_json_ld.@type', 'BreadcrumbList')
                );

            $this->actingAs($customer)->get(route('account.orders.index'))->assertOk();
            $this->actingAs($customer)->get(route('account.orders.show', $order->number))->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_sitemap_endpoint_command_and_backup_command_with_retention(): void
    {
        $vendor = Vendor::query()->create([
            'name' => 'Map Shop',
            'slug' => 'map-shop',
            'status' => VendorStatus::Active,
        ]);

        Product::query()->create([
            'vendor_id' => $vendor->id,
            'code' => 'PRD-PUB-1',
            'name' => 'Visible Phone',
            'slug' => 'visible-phone',
            'type' => ProductType::Simple,
            'regular_price' => 10000,
            'status' => ProductStatus::Published,
        ]);

        Product::query()->create([
            'vendor_id' => $vendor->id,
            'code' => 'PRD-DFT-1',
            'name' => 'Hidden Draft Phone',
            'slug' => 'hidden-draft-phone',
            'type' => ProductType::Simple,
            'regular_price' => 9000,
            'status' => ProductStatus::Draft,
        ]);

        $xmlResponse = $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = (string) $xmlResponse->getContent();
        $this->assertStringContainsString('/products/visible-phone', $xml);
        $this->assertStringContainsString('/shop/map-shop', $xml);
        $this->assertStringNotContainsString('/products/hidden-draft-phone', $xml);

        $sitemapPath = public_path('sitemap.xml');
        $backupDir = storage_path('app/backups');

        try {
            $this->artisan('seo:sitemap')->assertExitCode(0);
            $this->assertFileExists($sitemapPath);

            File::deleteDirectory($backupDir);
            $this->artisan('backup:run --keep=2')->assertExitCode(0);
            sleep(1);
            $this->artisan('backup:run --keep=2')->assertExitCode(0);
            sleep(1);
            $this->artisan('backup:run --keep=2')->assertExitCode(0);

            $archives = glob($backupDir.DIRECTORY_SEPARATOR.'nix-backup-*.zip') ?: [];
            $this->assertCount(2, $archives);

            $zip = new ZipArchive;
            $this->assertTrue($zip->open($archives[0]) === true);
            $this->assertNotFalse($zip->locateName('database/database.sql'));
            $zip->close();
        } finally {
            @unlink($sitemapPath);
            File::deleteDirectory($backupDir);
        }
    }
}
