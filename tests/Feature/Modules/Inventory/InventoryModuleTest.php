<?php

namespace Tests\Feature\Modules\Inventory;

use App\Contracts\StockKeeper;
use App\Enums\OrderStatusType;
use App\Enums\PaymentTerms;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\PurchaseStatus;
use App\Enums\StockMovementType;
use App\Enums\StockStatus;
use App\Enums\TransferStatusInv;
use App\Enums\VendorStatus;
use App\Events\Payments\PaymentSucceeded;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Sales\OrderService;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\GeoLocale\Models\Country;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\ProductStock;
use Modules\Inventory\Models\PurchaseOrder;
use Modules\Inventory\Models\StockMovement;
use Modules\Inventory\Models\StockTransfer;
use Modules\Inventory\Models\Supplier;
use Modules\Inventory\Services\StockService;
use Tests\TestCase;

class InventoryModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUserA;

    protected User $vendorUserB;

    protected User $customer;

    protected Vendor $vendorA;

    protected Vendor $vendorB;

    protected Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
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
            'name' => 'Alpha Store',
            'slug' => 'alpha-store',
            'email' => 'alpha@example.com',
            'status' => VendorStatus::Active,
            'commission_rate' => 10,
        ]);
        $this->vendorA->users()->attach($this->vendorUserA->id, ['role' => 'owner']);

        $this->vendorB = Vendor::query()->create([
            'name' => 'Beta Store',
            'slug' => 'beta-store',
            'email' => 'beta@example.com',
            'status' => VendorStatus::Active,
            'commission_rate' => 10,
        ]);
        $this->vendorB->users()->attach($this->vendorUserB->id, ['role' => 'owner']);
    }

    public function test_stock_keeper_is_bound_to_stock_service_and_bootstrap_is_idempotent(): void
    {
        $this->assertInstanceOf(StockService::class, app(StockKeeper::class));

        $product = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'INV-BOOT-001',
            'name' => 'Bootstrap Widget',
            'slug' => 'bootstrap-widget',
            'type' => ProductType::Simple,
            'regular_price' => 250,
            'min_price' => 250,
            'max_price' => 250,
            'manage_stock' => true,
            'stock_qty' => 15,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'sku' => 'BOOT-1',
        ]);

        Artisan::call('inventory:bootstrap');
        Artisan::call('inventory:bootstrap');

        $defaultA = InventoryLocation::query()->where('vendor_id', $this->vendorA->id)->where('is_default', true)->first();
        $this->assertNotNull($defaultA);
        $this->assertNotNull(InventoryLocation::query()->whereNull('vendor_id')->where('is_default', true)->first());

        $this->assertSame(
            1,
            ProductStock::query()->where('product_id', $product->id)->whereNull('variation_id')->count()
        );
        $this->assertSame(
            15,
            (int) ProductStock::query()->where('product_id', $product->id)->sum('qty')
        );
    }

    public function test_locations_suppliers_and_multi_location_adjustments_keep_sums_consistent(): void
    {
        // Admin creates two in-house locations
        $this->actingAs($this->admin)->post(route('admin.inventory.locations.store'), [
            'name' => 'Dhaka Hub',
            'is_default' => true,
            'is_active' => true,
        ])->assertRedirect(route('admin.inventory.locations.index'));

        $this->actingAs($this->admin)->post(route('admin.inventory.locations.store'), [
            'name' => 'Chittagong Hub',
            'is_default' => false,
            'is_active' => true,
        ])->assertRedirect(route('admin.inventory.locations.index'));

        $dhaka = InventoryLocation::query()->whereNull('vendor_id')->where('name', 'Dhaka Hub')->firstOrFail();
        $ctg = InventoryLocation::query()->whereNull('vendor_id')->where('name', 'Chittagong Hub')->firstOrFail();

        $product = Product::query()->create([
            'vendor_id' => null,
            'code' => 'INV-ADJ-001',
            'name' => 'In-House Monitor',
            'slug' => 'in-house-monitor',
            'type' => ProductType::Simple,
            'regular_price' => 12000,
            'min_price' => 12000,
            'max_price' => 12000,
            'manage_stock' => true,
            'stock_qty' => 0,
            'stock_status' => StockStatus::OutOfStock,
            'status' => ProductStatus::Published,
            'sku' => 'MON-1',
        ]);

        // Adjust +10 at Dhaka Hub, +5 at Chittagong Hub, then -3 at Dhaka Hub
        $this->actingAs($this->admin)->post(route('admin.inventory.adjust.store'), [
            'product_id' => $product->id,
            'location_id' => $dhaka->id,
            'adjust_type' => 'add',
            'quantity' => 10,
            'reason' => 'Count',
        ])->assertRedirect(route('admin.inventory.index'));

        $this->actingAs($this->admin)->post(route('admin.inventory.adjust.store'), [
            'product_id' => $product->id,
            'location_id' => $ctg->id,
            'adjust_type' => 'add',
            'quantity' => 5,
            'reason' => 'Count',
        ])->assertRedirect(route('admin.inventory.index'));

        $this->actingAs($this->admin)->post(route('admin.inventory.adjust.store'), [
            'product_id' => $product->id,
            'location_id' => $dhaka->id,
            'adjust_type' => 'subtract',
            'quantity' => 3,
            'reason' => 'Damaged',
        ])->assertRedirect(route('admin.inventory.index'));

        $product->refresh();
        $sumLocations = (int) ProductStock::query()->where('product_id', $product->id)->sum('qty');
        $this->assertSame(12, $sumLocations);
        $this->assertSame(12, (int) $product->stock_qty);
        $this->assertSame(StockStatus::InStock, $product->stock_status);

        // Negative adjustment exceeding stock is rejected when allow_negative=false
        $this->actingAs($this->admin)->post(route('admin.inventory.adjust.store'), [
            'product_id' => $product->id,
            'location_id' => $ctg->id,
            'adjust_type' => 'subtract',
            'quantity' => 99,
        ])->assertSessionHasErrors('quantity');

        // Variable product variation stock syncs variation + parent totals
        $varProduct = Product::query()->create([
            'vendor_id' => null,
            'code' => 'INV-VAR-001',
            'name' => 'Variable Jacket',
            'slug' => 'variable-jacket',
            'type' => ProductType::Variable,
            'regular_price' => 1500,
            'min_price' => 1500,
            'max_price' => 1500,
            'manage_stock' => true,
            'stock_qty' => 0,
            'stock_status' => StockStatus::OutOfStock,
            'status' => ProductStatus::Published,
        ]);

        $variation = ProductVariation::query()->create([
            'product_id' => $varProduct->id,
            'sku' => 'JCK-L',
            'regular_price' => 1500,
            'stock_qty' => 0,
            'stock_status' => StockStatus::OutOfStock,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)->post(route('admin.inventory.adjust.store'), [
            'product_id' => $varProduct->id,
            'variation_id' => $variation->id,
            'location_id' => $dhaka->id,
            'adjust_type' => 'add',
            'quantity' => 8,
        ])->assertRedirect();

        $this->actingAs($this->admin)->post(route('admin.inventory.adjust.store'), [
            'product_id' => $varProduct->id,
            'variation_id' => $variation->id,
            'location_id' => $ctg->id,
            'adjust_type' => 'add',
            'quantity' => 4,
        ])->assertRedirect();

        $this->assertSame(12, (int) $variation->fresh()->stock_qty);
        $this->assertSame(12, (int) $varProduct->fresh()->stock_qty);

        // Transactions page & settings page render cleanly
        $this->actingAs($this->admin)->get(route('admin.inventory.transactions.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.inventory.settings.edit'))->assertOk();
        $this->actingAs($this->admin)->put(route('admin.inventory.settings.update'), [
            'reduce_stock_on' => 'placed',
            'allow_negative' => false,
            'default_location_id' => $dhaka->id,
            'order_fulfill' => 'default',
            'stock_threshold' => 3,
            'notify_low_stock' => true,
            'notify_out_of_stock' => true,
        ])->assertRedirect();
    }

    public function test_purchase_order_partial_and_full_receive_and_print(): void
    {
        $location = InventoryLocation::query()->where('vendor_id', $this->vendorA->id)->firstOrFail();

        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.suppliers.store'), [
            'name' => 'Dhaka Wholesaler',
            'email' => 'wholesale@example.com',
            'is_active' => true,
        ])->assertRedirect(route('vendor.inventory.suppliers.index'));

        $supplier = Supplier::query()->where('vendor_id', $this->vendorA->id)->firstOrFail();

        $product = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'INV-PO-001',
            'name' => 'PO Keyboard',
            'slug' => 'po-keyboard',
            'type' => ProductType::Simple,
            'regular_price' => 2000,
            'cost_price' => 1200,
            'min_price' => 2000,
            'max_price' => 2000,
            'manage_stock' => true,
            'stock_qty' => 2,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'sku' => 'KB-1',
        ]);

        // Create draft PO for 10 units
        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.purchases.store'), [
            'supplier_id' => $supplier->id,
            'location_id' => $location->id,
            'payment_terms' => PaymentTerms::Net30->value,
            'purchase_date' => now()->toDateString(),
            'shipping_amount' => 100,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 10,
                    'unit_cost' => 1200,
                    'tax' => 50,
                ],
            ],
        ])->assertRedirect();

        $po = PurchaseOrder::query()->with('items')->firstOrFail();
        $this->assertSame(PurchaseStatus::Draft, $po->status);
        $this->assertSame(12150.0, (float) $po->grand_total);

        // Mark ordered
        $this->actingAs($this->vendorUserA)
            ->post(route('vendor.inventory.purchases.order', $po->id))
            ->assertRedirect();
        $this->assertSame(PurchaseStatus::Ordered, $po->fresh()->status);

        $item = $po->items->first();

        // Partial receive: 4 of 10
        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.purchases.receive.store', $po->id), [
            'items' => [
                ['purchase_order_item_id' => $item->id, 'receive_qty' => 4],
            ],
        ])->assertRedirect();

        $this->assertSame(PurchaseStatus::PartiallyReceived, $po->fresh()->status);
        $this->assertSame(6, (int) $product->fresh()->stock_qty);
        $this->assertSame(6, (int) ProductStock::query()->where('product_id', $product->id)->sum('qty'));

        // Over-receive rejected (remaining is 6)
        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.purchases.receive.store', $po->id), [
            'items' => [
                ['purchase_order_item_id' => $item->id, 'receive_qty' => 7],
            ],
        ])->assertSessionHasErrors('items.0.receive_qty');

        // Receive remaining 6
        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.purchases.receive.store', $po->id), [
            'items' => [
                ['purchase_order_item_id' => $item->id, 'receive_qty' => 6],
            ],
        ])->assertRedirect();

        $this->assertSame(PurchaseStatus::Received, $po->fresh()->status);
        $this->assertSame(12, (int) $product->fresh()->stock_qty);
        $this->assertSame(12, (int) ProductStock::query()->where('product_id', $product->id)->sum('qty'));

        // Print PDF works
        $pdfResponse = $this->actingAs($this->vendorUserA)->get(route('vendor.inventory.purchases.print', $po->id));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }

    public function test_stock_transfer_ship_receive_cancel_and_sum_consistency(): void
    {
        $loc1 = InventoryLocation::query()->where('vendor_id', $this->vendorA->id)->firstOrFail();
        $loc2 = InventoryLocation::query()->create([
            'vendor_id' => $this->vendorA->id,
            'name' => 'Alpha Branch 2',
            'slug' => 'alpha-branch-2',
            'is_default' => false,
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'INV-TR-001',
            'name' => 'Transfer Mouse',
            'slug' => 'transfer-mouse',
            'type' => ProductType::Simple,
            'regular_price' => 800,
            'min_price' => 800,
            'max_price' => 800,
            'manage_stock' => true,
            'stock_qty' => 20,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'sku' => 'MS-1',
        ]);

        // Same from/to rejected by validation
        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.transfers.store'), [
            'from_location_id' => $loc1->id,
            'to_location_id' => $loc1->id,
            'items' => [['product_id' => $product->id, 'qty' => 5]],
        ])->assertSessionHasErrors('to_location_id');

        // Create valid transfer of 7 units
        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.transfers.store'), [
            'from_location_id' => $loc1->id,
            'to_location_id' => $loc2->id,
            'items' => [['product_id' => $product->id, 'qty' => 7]],
        ])->assertRedirect();

        $transfer = StockTransfer::query()->with('items')->firstOrFail();
        $this->assertSame(TransferStatusInv::Draft, $transfer->status);

        // Ship -> deducts 7 from loc1
        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.transfers.ship', $transfer->id))->assertRedirect();
        $this->assertSame(TransferStatusInv::InTransit, $transfer->fresh()->status);
        $this->assertSame(13, (int) ProductStock::query()->where('product_id', $product->id)->where('location_id', $loc1->id)->value('qty'));
        $this->assertSame(13, (int) $product->fresh()->stock_qty);

        // Receive -> adds 7 to loc2; total sum returns to 20
        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.transfers.receive.store', $transfer->id))->assertRedirect();
        $this->assertSame(TransferStatusInv::Received, $transfer->fresh()->status);
        $this->assertSame(7, (int) ProductStock::query()->where('product_id', $product->id)->where('location_id', $loc2->id)->value('qty'));
        $this->assertSame(20, (int) ProductStock::query()->where('product_id', $product->id)->sum('qty'));
        $this->assertSame(20, (int) $product->fresh()->stock_qty);

        // In-transit cancellation restores stock back to source location
        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.transfers.store'), [
            'from_location_id' => $loc1->id,
            'to_location_id' => $loc2->id,
            'items' => [['product_id' => $product->id, 'qty' => 5]],
        ])->assertRedirect();

        $transfer2 = StockTransfer::query()->latest('id')->firstOrFail();
        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.transfers.ship', $transfer2->id))->assertRedirect();
        $this->assertSame(8, (int) ProductStock::query()->where('product_id', $product->id)->where('location_id', $loc1->id)->value('qty'));

        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.transfers.cancel', $transfer2->id))->assertRedirect();
        $this->assertSame(TransferStatusInv::Cancelled, $transfer2->fresh()->status);
        $this->assertSame(13, (int) ProductStock::query()->where('product_id', $product->id)->where('location_id', $loc1->id)->value('qty'));
        $this->assertSame(20, (int) $product->fresh()->stock_qty);
    }

    public function test_vendor_isolation_and_authorization(): void
    {
        $locationB = InventoryLocation::query()->where('vendor_id', $this->vendorB->id)->firstOrFail();
        $supplierB = Supplier::query()->create([
            'vendor_id' => $this->vendorB->id,
            'name' => 'Beta Supplier',
            'is_active' => true,
        ]);

        $productB = Product::query()->create([
            'vendor_id' => $this->vendorB->id,
            'code' => 'INV-ISO-001',
            'name' => 'Beta Item',
            'slug' => 'beta-item',
            'type' => ProductType::Simple,
            'regular_price' => 500,
            'min_price' => 500,
            'max_price' => 500,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        // Guest redirected to login
        $this->get(route('admin.inventory.index'))->assertRedirect();

        // Customer gets 403
        $this->actingAs($this->customer)->get(route('admin.inventory.index'))->assertForbidden();
        $this->actingAs($this->customer)->get(route('vendor.inventory.index'))->assertForbidden();

        // Vendor A cannot edit/delete Vendor B's location or supplier or adjust Vendor B's product
        $this->actingAs($this->vendorUserA)->get(route('vendor.inventory.locations.edit', $locationB->id))->assertForbidden();
        $this->actingAs($this->vendorUserA)->delete(route('vendor.inventory.locations.destroy', $locationB->id))->assertForbidden();
        $this->actingAs($this->vendorUserA)->get(route('vendor.inventory.suppliers.edit', $supplierB->id))->assertForbidden();

        $this->actingAs($this->vendorUserA)->post(route('vendor.inventory.adjust.store'), [
            'product_id' => $productB->id,
            'location_id' => $locationB->id,
            'adjust_type' => 'add',
            'quantity' => 5,
        ])->assertForbidden();
    }

    public function test_checkout_cancellation_and_paid_stock_reduction_write_movements(): void
    {
        PaymentGateway::query()->create([
            'code' => 'cod',
            'name' => 'Cash on Delivery',
            'is_active' => true,
            'supports_refund' => false,
            'sort_order' => 1,
        ]);

        $product = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'INV-ORD-001',
            'name' => 'Checkout Gadget',
            'slug' => 'checkout-gadget',
            'type' => ProductType::Simple,
            'regular_price' => 1000,
            'min_price' => 1000,
            'max_price' => 1000,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'allow_cod' => true,
        ]);

        $orderService = app(OrderService::class);

        $this->actingAs($this->customer)
            ->postJson(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 3])
            ->assertOk();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'cod',
            'same_as_billing' => true,
            'billing' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'email' => $this->customer->email,
                'phone' => '+8801700000001',
                'address_1' => 'House 1',
                'country_id' => $this->country->id,
                'zip' => '1207',
            ],
        ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();

        $this->assertSame(7, (int) $product->fresh()->stock_qty);
        $this->assertTrue(
            StockMovement::query()
                ->where('product_id', $product->id)
                ->where('type', StockMovementType::Sale->value)
                ->where('qty_change', -3)
                ->where('reference_type', 'order')
                ->where('reference_id', $order->id)
                ->exists()
        );

        // Cancel sub-order restores stock back to 10
        $cancelledStatus = OrderStatus::query()->where('type', OrderStatusType::Cancelled)->firstOrFail();
        $subOrder = $order->subOrders->firstOrFail();
        $orderService->changeSubOrderStatus($subOrder, $cancelledStatus, $this->admin, 'Customer requested');

        $this->assertSame(10, (int) $product->fresh()->stock_qty);
        $this->assertTrue(
            StockMovement::query()
                ->where('product_id', $product->id)
                ->where('type', StockMovementType::CancelRestock->value)
                ->where('qty_change', 3)
                ->exists()
        );

        // Test reduce_stock_on = 'paid': placement keeps 10, PaymentSucceeded deducts 2 idempotently
        app(SettingsRepository::class)->set('inventory.reduce_stock_on', 'paid');

        $this->actingAs($this->customer)
            ->postJson(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 2])
            ->assertOk();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'cod',
            'same_as_billing' => true,
            'billing' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'email' => $this->customer->email,
                'phone' => '+8801700000001',
                'address_1' => 'House 1',
                'country_id' => $this->country->id,
                'zip' => '1207',
            ],
        ])->assertRedirect();

        $order2 = Order::query()->latest('id')->firstOrFail();

        $this->assertSame(10, (int) $product->fresh()->stock_qty);

        $payment = Payment::query()->create([
            'order_id' => $order2->id,
            'user_id' => $this->customer->id,
            'gateway' => 'cod',
            'gateway_reference' => 'TEST-PAY-1',
            'amount' => $order2->grand_total,
            'currency' => $order2->currency,
            'amount_charged' => $order2->grand_total,
            'status' => 'succeeded',
            'paid_at' => now(),
        ]);

        PaymentSucceeded::dispatch($order2, $payment);
        PaymentSucceeded::dispatch($order2, $payment); // second dispatch must be idempotent

        $this->assertSame(8, (int) $product->fresh()->stock_qty);

        // Attempting to deduct more than available throws ValidationException when allow_negative=false
        $this->expectException(ValidationException::class);
        app(StockKeeper::class)->deduct($product->id, null, 50, $this->vendorA->id);
    }
}
