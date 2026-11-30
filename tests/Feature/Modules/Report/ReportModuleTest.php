<?php

namespace Tests\Feature\Modules\Report;

use App\Enums\OrderStatusType;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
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
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ReportModuleTest extends TestCase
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

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->vendorA = Vendor::query()->create([
            'name' => 'Report Vendor A',
            'slug' => 'report-vendor-a',
            'email' => 'rva@example.com',
            'status' => VendorStatus::Active,
        ]);
        $this->vendorA->users()->attach($this->vendorUserA->id, ['role' => 'owner']);

        $this->vendorB = Vendor::query()->create([
            'name' => 'Report Vendor B',
            'slug' => 'report-vendor-b',
            'email' => 'rvb@example.com',
            'status' => VendorStatus::Active,
        ]);
    }

    public function test_sales_reports_match_seeded_orders_enforce_vendor_scoping_and_export_csv(): void
    {
        $completedStatus = OrderStatus::query()->where('type', OrderStatusType::Completed)->firstOrFail();
        $cancelledStatus = OrderStatus::query()->where('type', OrderStatusType::Cancelled)->firstOrFail();

        $productA = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'RPT-A1',
            'name' => 'Report Prod A',
            'slug' => 'report-prod-a',
            'type' => ProductType::Simple,
            'regular_price' => 200,
            'min_price' => 200,
            'max_price' => 200,
            'manage_stock' => false,
            'stock_qty' => 0,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $productB = Product::query()->create([
            'vendor_id' => $this->vendorB->id,
            'code' => 'RPT-B1',
            'name' => 'Report Prod B',
            'slug' => 'report-prod-b',
            'type' => ProductType::Simple,
            'regular_price' => 300,
            'min_price' => 300,
            'max_price' => 300,
            'manage_stock' => false,
            'stock_qty' => 0,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        // Completed order today
        $order = Order::query()->create([
            'number' => 'NIX-RPT-1',
            'user_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'order_status_id' => $completedStatus->id,
            'currency' => 'BDT',
            'exchange_rate' => 1,
            'subtotal' => 700,
            'discount_total' => 50,
            'shipping_total' => 60,
            'tax_total' => 30,
            'refunded_total' => 20,
            'grand_total' => 740,
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => 'cod',
            'placed_at' => now(),
        ]);

        $subA = SubOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $this->vendorA->id,
            'number' => 'NIX-RPT-1-A',
            'order_status_id' => $completedStatus->id,
            'subtotal' => 400,
            'discount_total' => 20,
            'shipping_total' => 30,
            'tax_total' => 15,
            'grand_total' => 425,
        ]);

        $subB = SubOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $this->vendorB->id,
            'number' => 'NIX-RPT-1-B',
            'order_status_id' => $completedStatus->id,
            'subtotal' => 300,
            'discount_total' => 30,
            'shipping_total' => 30,
            'tax_total' => 15,
            'grand_total' => 315,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'sub_order_id' => $subA->id,
            'vendor_id' => $this->vendorA->id,
            'product_id' => $productA->id,
            'product_name' => $productA->name,
            'unit_price' => 200,
            'qty' => 2,
            'subtotal' => 400,
            'total' => 425,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'sub_order_id' => $subB->id,
            'vendor_id' => $this->vendorB->id,
            'product_id' => $productB->id,
            'product_name' => $productB->name,
            'unit_price' => 300,
            'qty' => 1,
            'subtotal' => 300,
            'total' => 315,
        ]);

        // Cancelled order must be excluded from totals
        Order::query()->create([
            'number' => 'NIX-RPT-CANCELLED',
            'user_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'order_status_id' => $cancelledStatus->id,
            'currency' => 'BDT',
            'exchange_rate' => 1,
            'subtotal' => 999,
            'grand_total' => 999,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => 'cod',
            'placed_at' => now(),
        ]);

        $today = now()->toDateString();

        // Admin sees combined totals (1 order, 3 items, 700 gross, 720 net after 20 refund)
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['from' => $today, 'to' => $today, 'group_by' => 'day']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Report::Admin/Reports/Index')
                ->where('totals.orders', 1)
                ->where('totals.items', 3)
                ->where('totals.gross', 700)
                ->where('totals.discount', 50)
                ->where('totals.shipping', 60)
                ->where('totals.tax', 30)
                ->where('totals.refunds', 20)
                ->where('totals.net', 720)
            );

        // Vendor A sees ONLY own sub-order totals (1 order, 2 items, 400 gross, 425 net)
        $this->actingAs($this->vendorUserA)
            ->get(route('vendor.reports.index', ['from' => $today, 'to' => $today, 'group_by' => 'month']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Report::Vendor/Reports/Index')
                ->where('totals.orders', 1)
                ->where('totals.items', 2)
                ->where('totals.gross', 400)
                ->where('totals.net', 425)
            );

        // CSV Export
        $csvResponse = $this->actingAs($this->admin)
            ->get(route('admin.reports.export', ['from' => $today, 'to' => $today, 'group_by' => 'day']));
        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('Period,Orders,Items,Gross,Discount,Shipping,Tax,Refunds,Net', $csv);
        $this->assertStringContainsString('720.00', $csv);

        // Customer blocked
        $this->actingAs($this->customer)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($this->customer)->get(route('vendor.reports.index'))->assertForbidden();
    }
}
