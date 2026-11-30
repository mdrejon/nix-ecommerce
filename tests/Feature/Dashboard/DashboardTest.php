<?php

namespace Tests\Feature\Dashboard;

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
use App\Models\Wallet;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUserA;

    protected User $vendorUserB;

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

        $this->vendorUserB = User::factory()->create();
        $this->vendorUserB->assignRole('vendor');

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->vendorA = Vendor::query()->create([
            'name' => 'Dash Vendor A',
            'slug' => 'dash-vendor-a',
            'email' => 'dva@example.com',
            'status' => VendorStatus::Active,
        ]);
        $this->vendorA->users()->attach($this->vendorUserA->id, ['role' => 'owner']);

        $this->vendorB = Vendor::query()->create([
            'name' => 'Dash Vendor B',
            'slug' => 'dash-vendor-b',
            'email' => 'dvb@example.com',
            'status' => VendorStatus::Pending,
        ]);
        $this->vendorB->users()->attach($this->vendorUserB->id, ['role' => 'owner']);

        Wallet::query()->create([
            'owner_type' => 'vendor',
            'owner_id' => $this->vendorA->id,
            'currency' => 'BDT',
            'balance' => 1250.50,
            'pending_balance' => 300.00,
        ]);
    }

    public function test_admin_and_vendor_dashboards_return_accurate_scoped_widgets_and_persist_layout(): void
    {
        $completedStatus = OrderStatus::query()->where('type', OrderStatusType::Completed)->firstOrFail();

        $productA = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'DASH-A1',
            'name' => 'Vendor A Item',
            'slug' => 'vendor-a-item',
            'type' => ProductType::Simple,
            'regular_price' => 500,
            'min_price' => 500,
            'max_price' => 500,
            'manage_stock' => true,
            'stock_qty' => 2,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $productB = Product::query()->create([
            'vendor_id' => $this->vendorB->id,
            'code' => 'DASH-B1',
            'name' => 'Vendor B Item',
            'slug' => 'vendor-b-item',
            'type' => ProductType::Simple,
            'regular_price' => 900,
            'min_price' => 900,
            'max_price' => 900,
            'manage_stock' => true,
            'stock_qty' => 50,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::PendingReview,
        ]);

        $order = Order::query()->create([
            'number' => 'NIX-DASH-1',
            'user_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'order_status_id' => $completedStatus->id,
            'currency' => 'BDT',
            'exchange_rate' => 1,
            'subtotal' => 1400,
            'grand_total' => 1400,
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => 'cod',
            'placed_at' => now(),
        ]);

        $subA = SubOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $this->vendorA->id,
            'number' => 'NIX-DASH-1-A',
            'order_status_id' => $completedStatus->id,
            'subtotal' => 500,
            'grand_total' => 500,
            'vendor_earning' => 450,
        ]);

        $subB = SubOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $this->vendorB->id,
            'number' => 'NIX-DASH-1-B',
            'order_status_id' => $completedStatus->id,
            'subtotal' => 900,
            'grand_total' => 900,
            'vendor_earning' => 810,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'sub_order_id' => $subA->id,
            'vendor_id' => $this->vendorA->id,
            'product_id' => $productA->id,
            'product_name' => $productA->name,
            'unit_price' => 500,
            'qty' => 1,
            'subtotal' => 500,
            'total' => 500,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'sub_order_id' => $subB->id,
            'vendor_id' => $this->vendorB->id,
            'product_id' => $productB->id,
            'product_name' => $productB->name,
            'unit_price' => 900,
            'qty' => 1,
            'subtotal' => 900,
            'total' => 900,
        ]);

        // Admin dashboard sees platform totals & pending approvals
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard', ['range' => 7]))
            ->assertOk()
            ->assertInertia(function (AssertableInertia $page): void {
                $page->component('Admin/Dashboard')->where('range', 7);

                $widgets = collect($page->toArray()['props']['widgets'])->keyBy('key');
                $this->assertSame(1400.0, (float) $widgets['admin_totals']['data']['sales']);
                $this->assertSame(1, (int) $widgets['admin_totals']['data']['orders']);
                $this->assertSame(1, (int) $widgets['admin_pending_approvals']['data']['products']);
                $this->assertSame(1, (int) $widgets['admin_pending_approvals']['data']['vendors']);
            });

        // Vendor A sees ONLY Vendor A data (500 sales, 1 order, 1 product, wallet balance)
        $this->actingAs($this->vendorUserA)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertInertia(function (AssertableInertia $page): void {
                $page->component('Vendor/Dashboard');

                $widgets = collect($page->toArray()['props']['widgets'])->keyBy('key');
                $this->assertSame(500.0, (float) $widgets['vendor_totals']['data']['sales']);
                $this->assertSame(1, (int) $widgets['vendor_totals']['data']['orders']);
                $this->assertSame(1, (int) $widgets['vendor_totals']['data']['products']);
                $this->assertSame(1250.5, (float) $widgets['vendor_totals']['data']['balance']);
                $this->assertCount(1, $widgets['vendor_low_stock']['data']['items']);
                $this->assertSame('Vendor A Item', $widgets['vendor_low_stock']['data']['items'][0]['name']);
            });

        // Persist custom layout & forget widget cache
        $customLayout = [
            ['key' => 'admin_totals', 'x' => 0, 'y' => 0, 'w' => 12, 'h' => 4, 'hidden' => false],
            ['key' => 'admin_sales_chart', 'x' => 0, 'y' => 4, 'w' => 6, 'h' => 4, 'hidden' => true],
        ];

        $this->actingAs($this->admin)
            ->put(route('admin.dashboard.layout.update'), ['layout' => $customLayout])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('admin.dashboard.forget-cache'))
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.0.key', 'admin_totals')
                ->where('layout.1.hidden', true)
            );

        // Customer forbidden from admin/vendor dashboards
        $this->actingAs($this->customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->customer)->get(route('vendor.dashboard'))->assertForbidden();
    }
}
