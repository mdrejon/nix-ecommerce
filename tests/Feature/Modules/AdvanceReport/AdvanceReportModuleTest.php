<?php

namespace Tests\Feature\Modules\AdvanceReport;

use App\Enums\OrderChannel;
use App\Enums\OrderStatusType;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTerms;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\PurchaseStatus;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Events\Orders\OrderPlaced;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia;
use Modules\AdvanceReport\Models\DailySalesStat;
use Modules\AdvanceReport\Reports\PosStaffDailySalesTotalReport;
use Modules\AdvanceReport\Reports\PosStaffSalesTotalReport;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\PurchaseOrder;
use Modules\Inventory\Models\PurchaseOrderItem;
use Modules\Inventory\Models\Supplier;
use Tests\TestCase;

class AdvanceReportModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUserA;

    protected User $customer;

    protected Vendor $vendorA;

    protected Vendor $vendorB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->vendorUserA = User::factory()->create();
        $this->vendorUserA->assignRole('vendor');

        $this->customer = User::factory()->create(['name' => 'Rahim Customer', 'email' => 'rahim@example.com']);
        $this->customer->assignRole('customer');

        $this->vendorA = Vendor::query()->create([
            'name' => 'Adv Vendor A',
            'slug' => 'adv-vendor-a',
            'email' => 'ava@example.com',
            'status' => VendorStatus::Active,
        ]);
        $this->vendorA->users()->attach($this->vendorUserA->id, ['role' => 'owner']);

        $this->vendorB = Vendor::query()->create([
            'name' => 'Adv Vendor B',
            'slug' => 'adv-vendor-b',
            'email' => 'avb@example.com',
            'status' => VendorStatus::Active,
        ]);
    }

    public function test_all_advance_reports_verify_totals_vendor_scoping_daily_stats_and_csv_export(): void
    {
        $completedStatus = OrderStatus::query()->where('type', OrderStatusType::Completed)->firstOrFail();

        $productA = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'ADV-A1',
            'name' => 'Alpha Watch',
            'slug' => 'alpha-watch',
            'type' => ProductType::Simple,
            'regular_price' => 500,
            'cost_price' => 300,
            'min_price' => 500,
            'max_price' => 500,
            'manage_stock' => false,
            'stock_qty' => 0,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'sku' => 'AW-1',
        ]);

        $productB = Product::query()->create([
            'vendor_id' => $this->vendorB->id,
            'code' => 'ADV-B1',
            'name' => 'Beta Shoes',
            'slug' => 'beta-shoes',
            'type' => ProductType::Simple,
            'regular_price' => 800,
            'cost_price' => 500,
            'min_price' => 800,
            'max_price' => 800,
            'manage_stock' => false,
            'stock_qty' => 0,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'sku' => 'BS-1',
        ]);

        $order = Order::query()->create([
            'number' => 'NIX-ADV-1',
            'user_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'order_status_id' => $completedStatus->id,
            'currency' => 'BDT',
            'exchange_rate' => 1,
            'channel' => OrderChannel::Web,
            'subtotal' => 1800,
            'discount_total' => 100,
            'shipping_total' => 50,
            'tax_total' => 90,
            'refunded_total' => 0,
            'grand_total' => 1840,
            'paid_total' => 1840,
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => 'cod',
            'placed_at' => now(),
        ]);

        $subA = SubOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $this->vendorA->id,
            'number' => 'NIX-ADV-1-A',
            'order_status_id' => $completedStatus->id,
            'subtotal' => 1000,
            'discount_total' => 50,
            'shipping_total' => 25,
            'tax_total' => 50,
            'grand_total' => 1025,
        ]);

        $subB = SubOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $this->vendorB->id,
            'number' => 'NIX-ADV-1-B',
            'order_status_id' => $completedStatus->id,
            'subtotal' => 800,
            'discount_total' => 50,
            'shipping_total' => 25,
            'tax_total' => 40,
            'grand_total' => 815,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'sub_order_id' => $subA->id,
            'vendor_id' => $this->vendorA->id,
            'product_id' => $productA->id,
            'product_name' => $productA->name,
            'sku' => 'AW-1',
            'unit_price' => 500,
            'cost_price' => 300,
            'qty' => 2,
            'subtotal' => 1000,
            'discount' => 50,
            'tax' => 50,
            'total' => 1000,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'sub_order_id' => $subB->id,
            'vendor_id' => $this->vendorB->id,
            'product_id' => $productB->id,
            'product_name' => $productB->name,
            'sku' => 'BS-1',
            'unit_price' => 800,
            'cost_price' => 500,
            'qty' => 1,
            'subtotal' => 800,
            'discount' => 50,
            'tax' => 40,
            'total' => 790,
        ]);

        // Purchase orders for Vendor A & Vendor B
        $locA = InventoryLocation::query()->where('vendor_id', $this->vendorA->id)->firstOrFail();
        $supA = Supplier::query()->create(['vendor_id' => $this->vendorA->id, 'name' => 'Sup A', 'is_active' => true]);
        $poA = PurchaseOrder::query()->create([
            'vendor_id' => $this->vendorA->id,
            'supplier_id' => $supA->id,
            'location_id' => $locA->id,
            'number' => 'PO-ADV-A',
            'status' => PurchaseStatus::Ordered,
            'currency' => 'BDT',
            'payment_terms' => PaymentTerms::Net15,
            'purchase_date' => now()->toDateString(),
            'subtotal' => 600,
            'tax_total' => 30,
            'shipping_amount' => 20,
            'grand_total' => 650,
            'created_by' => $this->vendorUserA->id,
        ]);
        PurchaseOrderItem::query()->create([
            'purchase_order_id' => $poA->id,
            'product_id' => $productA->id,
            'qty' => 2,
            'received_qty' => 0,
            'unit_cost' => 300,
            'tax' => 30,
            'total' => 630,
        ]);

        // Event listener & rebuild command populate daily_sales_stats
        OrderPlaced::dispatch($order);
        Artisan::call('reports:rebuild', [
            '--from' => now()->toDateString(),
            '--to' => now()->toDateString(),
        ]);

        $platformStat = DailySalesStat::query()->whereNull('vendor_id')->firstOrFail();
        $this->assertSame(1, $platformStat->orders_count);
        $this->assertSame(3, $platformStat->items_sold);
        $this->assertSame(1800.0, (float) $platformStat->gross);
        $this->assertSame(1100.0, (float) $platformStat->cost); // 2*300 + 1*500
        $this->assertSame(600.0, (float) $platformStat->profit); // (1800 - 100) - 1100

        $today = now()->toDateString();

        // Index lists 11 reports when POS is enabled, 9 when POS is disabled
        $posEnabled = module_enabled('Pos');
        $this->actingAs($this->admin)
            ->get(route('admin.advance-reports.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('AdvanceReport::Admin/Index')
                ->has('reports', $posEnabled ? 11 : 9)
            );
        $posReportResponse = $this->actingAs($this->admin)->get(route('admin.advance-reports.show', 'pos-staff-sales-total'));
        $posEnabled ? $posReportResponse->assertOk() : $posReportResponse->assertNotFound();

        // Check each of the 9 active reports on Admin + Vendor scoping
        $expectedAdminTotals = [
            'payments-by-order' => ['grand_total' => 1840, 'paid_total' => 1840],
            'profit-loss-by-order' => ['gross' => 1800, 'cost' => 1100, 'profit' => 600],
            'profit-loss-by-product' => ['qty_sold' => 3, 'net_sales' => 1700, 'profit' => 600],
            'profit-loss-over-time' => ['orders_count' => 1, 'profit' => 600],
            'purchase-orders-over-time' => ['orders_count' => 1, 'grand_total' => 650],
            'sales-by-customer-name' => ['orders_count' => 1, 'net' => 1840],
            'total-sales-by-order' => ['orders_count' => 1, 'grand_total' => 1840],
            'total-sales-by-product' => ['qty_sold' => 3, 'gross' => 1800],
            'total-sales-over-time' => ['orders_count' => 1, 'net' => 1840],
        ];

        foreach ($expectedAdminTotals as $slug => $assertions) {
            $this->actingAs($this->admin)
                ->get(route('admin.advance-reports.show', ['report' => $slug, 'from' => $today, 'to' => $today]))
                ->assertOk()
                ->assertInertia(function (AssertableInertia $page) use ($slug, $assertions): void {
                    $page->component('AdvanceReport::Admin/Show')->where('report.slug', $slug);
                    foreach ($assertions as $key => $value) {
                        $page->where("totals.{$key}", $value);
                    }
                });
        }

        // Vendor A sees only Vendor A data across reports (profit = (1000 - 50) - 600 = 350)
        $this->actingAs($this->vendorUserA)
            ->get(route('vendor.advance-reports.show', ['report' => 'profit-loss-by-order', 'from' => $today, 'to' => $today]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('AdvanceReport::Vendor/Show')
                ->where('totals.gross', 1000)
                ->where('totals.cost', 600)
                ->where('totals.profit', 350)
            );

        // CSV Export works
        $csvResponse = $this->actingAs($this->admin)
            ->get(route('admin.advance-reports.export', ['report' => 'total-sales-by-product', 'from' => $today, 'to' => $today]));
        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('Alpha Watch', $csv);
        $this->assertStringContainsString('Beta Shoes', $csv);

        // Also unit-verify the 2 POS report definitions directly against POS channel orders
        Order::query()->create([
            'number' => 'NIX-POS-1',
            'user_id' => $this->customer->id,
            'customer_name' => 'Walk-in',
            'order_status_id' => $completedStatus->id,
            'currency' => 'BDT',
            'exchange_rate' => 1,
            'channel' => OrderChannel::Pos,
            'subtotal' => 450,
            'discount_total' => 50,
            'grand_total' => 400,
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => 'cash',
            'placed_at' => now(),
        ]);

        $posDaily = app(PosStaffDailySalesTotalReport::class)->query(['from' => $today, 'to' => $today]);
        $posTotal = app(PosStaffSalesTotalReport::class)->query(['from' => $today, 'to' => $today]);
        $this->assertSame(400.0, (float) $posDaily['totals']['net']);
        $this->assertSame(400.0, (float) $posTotal['totals']['net']);

        // Customer blocked
        $this->actingAs($this->customer)->get(route('admin.advance-reports.index'))->assertForbidden();
    }
}
