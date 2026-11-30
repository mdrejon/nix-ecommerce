<?php

namespace Tests\Feature\Modules\Pos;

use App\Enums\OrderChannel;
use App\Enums\OrderStatusType;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\GeoLocale\Models\Country;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\ProductStock;
use Modules\Inventory\Models\StockMovement;
use Modules\Pos\Models\PosSession;
use Tests\TestCase;

class PosModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUser;

    protected User $customer;

    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->vendorUser = User::factory()->create();
        $this->vendorUser->assignRole('vendor');

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->vendor = Vendor::query()->create([
            'name' => 'POS Store',
            'slug' => 'pos-store',
            'email' => 'pos@example.com',
            'status' => VendorStatus::Active,
            'commission_rate' => 10,
        ]);
        $this->vendor->users()->attach($this->vendorUser->id, ['role' => 'owner']);
    }

    public function test_pos_session_barcode_checkout_location_stock_and_expected_cash(): void
    {
        $locationA = InventoryLocation::query()->where('vendor_id', $this->vendor->id)->firstOrFail();
        $locationB = InventoryLocation::query()->create([
            'vendor_id' => $this->vendor->id,
            'name' => 'Retail Counter 2',
            'slug' => 'retail-counter-2',
            'is_default' => false,
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'vendor_id' => $this->vendor->id,
            'code' => 'POS-PROD-1',
            'name' => 'POS Barcode Shirt',
            'slug' => 'pos-barcode-shirt',
            'type' => ProductType::Simple,
            'regular_price' => 500,
            'min_price' => 500,
            'max_price' => 500,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'sku' => 'SHIRT-POS',
            'barcode' => '8801234567890',
        ]);

        // Put 4 units at Counter 2 (total across locations becomes 14)
        ProductStock::query()->create([
            'product_id' => $product->id,
            'variation_id' => null,
            'location_id' => $locationB->id,
            'qty' => 4,
            'reserved_qty' => 0,
        ]);
        $product->update(['stock_qty' => 14]);

        // Vendor opens POS session at Counter 2 with 1000 opening cash
        $this->actingAs($this->vendorUser)->post(route('vendor.pos.sessions.open'), [
            'location_id' => $locationB->id,
            'opening_cash' => 1000,
        ])->assertRedirect();

        $session = PosSession::query()->firstOrFail();

        // Barcode search returns product with locationB stock (4)
        $this->actingAs($this->vendorUser)
            ->getJson(route('vendor.pos.products', ['barcode' => '8801234567890']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.stock_qty', 4);

        // Create quick walk-in customer
        $custResp = $this->actingAs($this->vendorUser)
            ->postJson(route('vendor.pos.customers.store'), [
                'name' => 'Walk-in Buyer',
                'phone' => '+8801711000001',
            ])
            ->assertCreated();
        $customerId = (int) $custResp->json('customer.id');

        // Cash checkout: 2 * 500 - 100 discount = 900 cash
        $this->actingAs($this->vendorUser)->post(route('vendor.pos.checkout'), [
            'customer_id' => $customerId,
            'payment_method' => 'cash',
            'discount' => 100,
            'items' => [
                ['product_id' => $product->id, 'qty' => 2],
            ],
        ])->assertRedirect();

        $cashOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(OrderChannel::Pos, $cashOrder->channel);
        $this->assertSame($session->id, $cashOrder->pos_session_id);
        $this->assertSame(0.0, (float) $cashOrder->shipping_total);
        $this->assertSame(100.0, (float) $cashOrder->discount_total);
        $this->assertSame(900.0, (float) $cashOrder->grand_total);
        $this->assertSame(PaymentStatus::Paid, $cashOrder->payment_status);
        $this->assertSame(OrderStatusType::Completed, $cashOrder->status->type);

        // Stock deducted ONLY from locationB (4 -> 2), locationA unchanged (10), total = 12
        $this->assertSame(2, (int) ProductStock::query()->where('product_id', $product->id)->where('location_id', $locationB->id)->value('qty'));
        $this->assertSame(10, (int) ProductStock::query()->where('product_id', $product->id)->where('location_id', $locationA->id)->value('qty'));
        $this->assertSame(12, (int) $product->fresh()->stock_qty);
        $this->assertTrue(
            StockMovement::query()
                ->where('location_id', $locationB->id)
                ->where('type', StockMovementType::PosSale->value)
                ->where('qty_change', -2)
                ->exists()
        );

        // Card checkout: 1 * 500 = 500 card (should NOT increase expected cash)
        $this->actingAs($this->vendorUser)->post(route('vendor.pos.checkout'), [
            'payment_method' => 'card',
            'items' => [
                ['product_id' => $product->id, 'qty' => 1],
            ],
        ])->assertRedirect();

        // Receipt PDF renders cleanly
        $pdf = $this->actingAs($this->vendorUser)->get(route('vendor.pos.receipt', ['number' => $cashOrder->number, 'pdf' => 1]));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));

        // Close session: expected_cash = 1000 opening + 900 cash = 1900
        $this->actingAs($this->vendorUser)->post(route('vendor.pos.sessions.close', $session->id), [
            'closing_cash' => 1900,
        ])->assertRedirect();

        $session->refresh();
        $this->assertNotNull($session->closed_at);
        $this->assertSame(1900.0, (float) $session->expected_cash);
        $this->assertSame(1900.0, (float) $session->closing_cash);

        // AdvanceReport POS staff report is now unlocked when Pos module is enabled!
        $this->actingAs($this->vendorUser)
            ->get(route('vendor.advance-reports.show', 'pos-staff-sales-total'))
            ->assertOk();

        // Customer blocked
        $this->actingAs($this->customer)->get(route('admin.pos.index'))->assertForbidden();
    }
}
