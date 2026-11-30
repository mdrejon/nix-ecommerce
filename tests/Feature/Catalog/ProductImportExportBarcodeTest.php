<?php

namespace Tests\Feature\Catalog;

use App\Enums\ProductStatus;
use App\Enums\TransferDirection;
use App\Enums\TransferStatus;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Models\DataTransfer;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ProductImportExportBarcodeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUser;

    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->vendorUser = User::factory()->create();
        $this->vendorUser->assignRole('vendor');
        $this->vendor = Vendor::query()->create(['name' => 'Gadget Mart', 'status' => VendorStatus::Active]);
        $this->vendor->users()->attach($this->vendorUser->id, ['role' => VendorMemberRole::Owner->value]);
    }

    public function test_import_products_sample_and_row_error_reporting(): void
    {
        Storage::fake('local');

        $this->actingAs($this->admin)
            ->get(route('admin.products.import.sample'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = "sku,name,type,regular_price,stock_qty,status,category,barcode\n"
            ."IMP-001,Imported Mouse,simple,650,15,published,Electronics,88001\n"
            ."BAD-002,,simple,-10,5,published,Electronics,88002\n";

        $file = UploadedFile::fake()->createWithContent('products.csv', $csv);

        $this->actingAs($this->admin)->post(route('admin.products.import.store'), [
            'file' => $file,
        ])->assertRedirect();

        $transfer = DataTransfer::query()
            ->where('direction', TransferDirection::Import)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(TransferStatus::Completed, $transfer->status);
        $this->assertSame(2, $transfer->total_rows);
        $this->assertSame(1, $transfer->processed_rows);
        $this->assertSame(1, $transfer->failed_rows);
        $this->assertCount(1, $transfer->errors);

        $product = Product::query()->where('sku', 'IMP-001')->firstOrFail();
        $this->assertSame('Imported Mouse', $product->name);
        $this->assertSame(ProductStatus::Published, $product->status);
    }

    public function test_export_products_and_owner_only_download_guard(): void
    {
        Storage::fake('local');

        Product::query()->create([
            'vendor_id' => $this->vendor->id,
            'code' => 'EXP000000000001',
            'name' => 'Vendor Earbuds',
            'sku' => 'EAR-001',
            'type' => 'simple',
            'regular_price' => 1200,
            'min_price' => 1200,
            'max_price' => 1200,
            'status' => ProductStatus::Published,
        ]);

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.products.export.store'))
            ->assertRedirect();

        $transfer = DataTransfer::query()
            ->where('direction', TransferDirection::Export)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(TransferStatus::Completed, $transfer->status);
        $this->assertSame(1, $transfer->processed_rows);

        // Owner can download
        $this->actingAs($this->vendorUser)
            ->get(route('vendor.exports.download', $transfer))
            ->assertOk();

        // Another user (even admin/other vendor) is blocked from downloading someone else's export
        $this->actingAs($this->admin)
            ->get(route('admin.exports.download', $transfer))
            ->assertForbidden();
    }

    public function test_barcode_labels_and_settings(): void
    {
        $product = Product::query()->create([
            'code' => 'BRC000000000001',
            'name' => 'Barcode Watch',
            'sku' => 'WATCH-1',
            'barcode' => '9900112233',
            'type' => 'simple',
            'regular_price' => 3500,
            'min_price' => 3500,
            'max_price' => 3500,
            'status' => ProductStatus::Published,
        ]);

        $this->actingAs($this->admin)->put(route('admin.barcode.settings.update'), [
            'label_width' => 50,
            'label_height' => 25,
            'show_name' => true,
            'show_price' => true,
            'format' => 'CODE128',
        ])->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.barcode.product', ['items' => [['product_id' => $product->id, 'qty' => 3]]]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Barcode/Product')
                ->where('labels.0.barcode', '9900112233')
                ->where('labels.0.qty', 3)
                ->where('settings.format', 'CODE128')
            );
    }
}
