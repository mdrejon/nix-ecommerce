<?php

namespace Tests\Feature\Sales;

use App\Enums\OrderChannel;
use App\Enums\OrderStatusType;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\ShippingProvider;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\GeoLocale\Models\Country;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorAUser;

    protected User $vendorBUser;

    protected User $customer;

    protected Vendor $vendorA;

    protected Vendor $vendorB;

    protected Product $productA;

    protected Product $productB;

    protected Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->customer = User::factory()->create(['phone' => '+8801711111111']);
        $this->customer->assignRole('customer');

        $this->vendorA = Vendor::query()->create([
            'name' => 'Vendor One',
            'slug' => 'vendor-one',
            'email' => 'va@example.com',
            'status' => VendorStatus::Active,
        ]);
        $this->vendorAUser = User::factory()->create();
        $this->vendorAUser->assignRole('vendor');
        DB::table('vendor_user')->insert([
            'vendor_id' => $this->vendorA->id,
            'user_id' => $this->vendorAUser->id,
            'role' => VendorMemberRole::Owner->value,
        ]);

        $this->vendorB = Vendor::query()->create([
            'name' => 'Vendor Two',
            'slug' => 'vendor-two',
            'email' => 'vb@example.com',
            'status' => VendorStatus::Active,
        ]);
        $this->vendorBUser = User::factory()->create();
        $this->vendorBUser->assignRole('vendor');
        DB::table('vendor_user')->insert([
            'vendor_id' => $this->vendorB->id,
            'user_id' => $this->vendorBUser->id,
            'role' => VendorMemberRole::Owner->value,
        ]);

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
        ]);

        $this->productA = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'ORDM00000000001',
            'name' => 'Desk Lamp',
            'slug' => 'desk-lamp',
            'type' => ProductType::Simple,
            'sku' => 'DL-1',
            'regular_price' => 200,
            'min_price' => 200,
            'max_price' => 200,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $this->productB = Product::query()->create([
            'vendor_id' => $this->vendorB->id,
            'code' => 'ORDM00000000002',
            'name' => 'Mouse Pad',
            'slug' => 'mouse-pad',
            'type' => ProductType::Simple,
            'sku' => 'MP-1',
            'regular_price' => 100,
            'min_price' => 100,
            'max_price' => 100,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_order_statuses_crud_and_system_protection(): void
    {
        $systemStatus = OrderStatus::query()->where('is_system', true)->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('admin.order-statuses.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/OrderStatuses/Index'));

        $this->actingAs($this->admin)
            ->delete(route('admin.order-statuses.destroy', $systemStatus))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('order_statuses', ['id' => $systemStatus->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.order-statuses.store'), [
                'name' => 'Packed Ready',
                'type' => OrderStatusType::Processing->value,
                'color' => 'info',
                'sort_order' => 15,
            ])
            ->assertRedirect();

        $custom = OrderStatus::query()->where('name', 'Packed Ready')->firstOrFail();
        $this->actingAs($this->admin)
            ->delete(route('admin.order-statuses.destroy', $custom))
            ->assertRedirect();

        $this->assertDatabaseMissing('order_statuses', ['id' => $custom->id]);
    }

    public function test_state_machine_vendor_isolation_shipments_aggregate_status_and_invoice(): void
    {
        $order = $this->placeMultiVendorOrder();
        $subA = $order->subOrders()->where('vendor_id', $this->vendorA->id)->firstOrFail();
        $subB = $order->subOrders()->where('vendor_id', $this->vendorB->id)->firstOrFail();

        $pending = OrderStatus::query()->where('type', OrderStatusType::Pending)->firstOrFail();
        $processing = OrderStatus::query()->where('type', OrderStatusType::Processing)->firstOrFail();
        $delivered = OrderStatus::query()->where('type', OrderStatusType::Delivered)->firstOrFail();
        $completed = OrderStatus::query()->where('type', OrderStatusType::Completed)->firstOrFail();

        // Illegal transition pending -> delivered rejected
        $this->actingAs($this->admin)
            ->post(route('admin.orders.status', $order->number), [
                'sub_order_id' => $subA->id,
                'order_status_id' => $delivered->id,
            ])
            ->assertSessionHasErrors('order_status_id');

        // Vendor A cannot access or change Vendor B's sub-order
        $this->actingAs($this->vendorAUser)
            ->get(route('vendor.orders.show', $subB->number))
            ->assertForbidden();

        $this->actingAs($this->vendorAUser)
            ->post(route('vendor.orders.status', $subB->number), [
                'order_status_id' => $processing->id,
            ])
            ->assertForbidden();

        // Vendor A moves SubOrder A to processing -> parent becomes processing
        $this->actingAs($this->vendorAUser)
            ->post(route('vendor.orders.status', $subA->number), [
                'order_status_id' => $processing->id,
                'note' => 'Started packing',
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatusType::Processing, $order->fresh()->status->type);

        // Partial shipment on SubOrder A (qty 1 of 2) -> status transitions to shipped
        $provider = ShippingProvider::query()->create([
            'name' => 'Steadfast',
            'slug' => 'steadfast',
            'tracking_url' => 'https://steadfast.example/track/{tracking_number}',
            'is_active' => true,
        ]);

        $itemA = $subA->items->firstOrFail();
        $this->actingAs($this->vendorAUser)
            ->post(route('vendor.orders.shipments.store', $subA->number), [
                'shipping_provider_id' => $provider->id,
                'tracking_number' => 'TRK-1001',
                'items' => [['order_item_id' => $itemA->id, 'qty' => 1]],
            ])
            ->assertRedirect();

        $this->assertSame(1, $itemA->fresh()->shipped_qty);
        $this->assertSame(OrderStatusType::Shipped, $subA->fresh()->status->type);
        $this->assertDatabaseHas('shipments', [
            'sub_order_id' => $subA->id,
            'tracking_number' => 'TRK-1001',
            'tracking_url' => 'https://steadfast.example/track/TRK-1001',
        ]);

        // Vendor B progresses B to processing -> shipped -> completed while A reaches completed -> parent becomes completed
        $this->actingAs($this->vendorBUser)->post(route('vendor.orders.status', $subB->number), ['order_status_id' => $processing->id])->assertRedirect();
        $this->actingAs($this->vendorBUser)->post(route('vendor.orders.status', $subB->number), ['order_status_id' => $completed->id])->assertRedirect();
        $this->assertSame(OrderStatusType::Processing, $order->fresh()->status->type);

        $this->actingAs($this->vendorAUser)->post(route('vendor.orders.status', $subA->number), ['order_status_id' => $completed->id])->assertRedirect();
        $this->assertSame(OrderStatusType::Completed, $order->fresh()->status->type);
        $this->assertNotNull($order->fresh()->completed_at);

        // Illegal backward transition completed -> pending rejected
        $this->actingAs($this->admin)
            ->post(route('admin.orders.status', $order->number), [
                'sub_order_id' => $subA->id,
                'order_status_id' => $pending->id,
            ])
            ->assertSessionHasErrors('order_status_id');

        // PDF invoice renders for admin, vendor (scoped), and customer
        $pdfRes = $this->actingAs($this->admin)->get(route('admin.orders.invoice', $order->number))->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());

        $this->actingAs($this->vendorAUser)->get(route('vendor.orders.invoice', $subA->number))->assertOk();
        $this->actingAs($this->customer)->get(route('account.orders.invoice', $order->number))->assertOk();

        // Guest order tracking works with order number + email or phone
        $this->get(route('track-order', ['number' => $order->number, 'contact' => $this->customer->email]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/TrackOrder')
                ->where('order.number', $order->number)
                ->has('order.sub_orders', 2)
            );
    }

    public function test_customer_cancel_restores_stock_and_admin_can_create_manual_order(): void
    {
        $order = $this->placeMultiVendorOrder();
        $this->assertSame(8, $this->productA->fresh()->stock_qty);
        $this->assertSame(9, $this->productB->fresh()->stock_qty);

        // Customer cancels pending order -> stock restored
        $this->actingAs($this->customer)
            ->post(route('account.orders.cancel', $order->number), ['note' => 'Changed mind'])
            ->assertRedirect();

        $this->assertSame(OrderStatusType::Cancelled, $order->fresh()->status->type);
        $this->assertSame(10, $this->productA->fresh()->stock_qty);
        $this->assertSame(10, $this->productB->fresh()->stock_qty);

        // Admin manual order creation (channel = admin) + mark paid
        $this->actingAs($this->admin)
            ->post(route('admin.orders.store'), [
                'user_id' => $this->customer->id,
                'items' => [
                    ['product_id' => $this->productA->id, 'qty' => 1],
                ],
                'billing' => [
                    'first_name' => 'Admin Created',
                    'email' => $this->customer->email,
                    'phone' => '+8801711111111',
                    'address_1' => 'Motijheel',
                    'country_id' => $this->country->id,
                ],
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $manualOrder = Order::query()->where('channel', OrderChannel::Admin->value)->firstOrFail();
        $this->assertSame(9, $this->productA->fresh()->stock_qty);

        $this->actingAs($this->admin)
            ->post(route('admin.orders.mark-paid', $manualOrder->number))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $manualOrder->fresh()->payment_status);
    }

    protected function placeMultiVendorOrder(): Order
    {
        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->productA->id,
            'qty' => 2,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->productB->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Farhan',
                'email' => $this->customer->email,
                'phone' => '+8801711111111',
                'address_1' => 'Banani',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'bank',
        ])->assertRedirect();

        return Order::query()->latest('id')->firstOrFail();
    }
}
