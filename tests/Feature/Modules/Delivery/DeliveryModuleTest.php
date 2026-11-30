<?php

namespace Tests\Feature\Modules\Delivery;

use App\Enums\DeliveryAssignmentStatus;
use App\Enums\Gender;
use App\Enums\LicenseStatus;
use App\Enums\OrderStatusType;
use App\Enums\PaymentStatus;
use App\Enums\VendorStatus;
use App\Enums\WithdrawalMethodType;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wallet;
use App\Models\WithdrawalMethod;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Modules\Delivery\Models\DeliveryAssignment;
use Modules\Delivery\Models\DeliveryMan;
use Tests\TestCase;

class DeliveryModuleTest extends TestCase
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

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->vendorUser = User::factory()->create();
        $this->vendorUser->assignRole('vendor');

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->vendor = Vendor::query()->create([
            'name' => 'Del Vendor',
            'slug' => 'del-vendor',
            'email' => 'dv@example.com',
            'status' => VendorStatus::Active,
        ]);
        $this->vendor->users()->attach($this->vendorUser->id, ['role' => 'owner']);
    }

    public function test_delivery_man_crud_assignment_cod_collection_sub_order_sync_and_withdrawal(): void
    {
        // Admin creates delivery man
        $this->actingAs($this->admin)->post(route('admin.delivery.carriers.store'), [
            'name' => 'Kamal Rider',
            'email' => 'kamal@example.com',
            'phone' => '+8801711223344',
            'gender' => Gender::Male->value,
            'password' => 'Secret1234!',
            'address' => 'Mirpur, Dhaka',
            'license_number' => 'DL-100200',
            'license_status' => LicenseStatus::Verified->value,
            'commission_flat' => 40,
            'commission_percent' => 5,
            'is_active' => true,
        ])->assertRedirect(route('admin.delivery.carriers.index'));

        $deliveryMan = DeliveryMan::query()->with('user')->firstOrFail();
        $riderUser = $deliveryMan->user;
        $this->assertTrue($riderUser->hasRole('delivery-man'));

        $processingStatus = OrderStatus::query()->where('type', OrderStatusType::Processing)->firstOrFail();

        $order = Order::query()->create([
            'number' => 'NIX-DEL-1',
            'user_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'order_status_id' => $processingStatus->id,
            'currency' => 'BDT',
            'exchange_rate' => 1,
            'subtotal' => 1000,
            'grand_total' => 1000,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => 'cod',
            'placed_at' => now(),
        ]);

        $subOrder = SubOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $this->vendor->id,
            'number' => 'NIX-DEL-1-S1',
            'order_status_id' => $processingStatus->id,
            'subtotal' => 1000,
            'grand_total' => 1000,
        ]);

        // Order view exposes delivery_men when Delivery module is enabled
        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order->number))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('options.delivery_men', 1)
            );

        // Assign delivery man to sub-order -> COD=1000, commission = 40 + 5% of 1000 = 90
        $this->actingAs($this->admin)->post(route('admin.delivery.assignments.store'), [
            'sub_order_id' => $subOrder->id,
            'delivery_man_id' => $deliveryMan->id,
        ])->assertRedirect();

        $assignment = DeliveryAssignment::query()->firstOrFail();
        $this->assertSame(1000.0, (float) $assignment->cod_amount);
        $this->assertSame(90.0, (float) $assignment->commission);

        // Delivery panel lists assignment
        $this->actingAs($riderUser)
            ->get(route('delivery.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Delivery::Delivery/Index')
                ->has('assignments.data', 1)
            );

        // Picked up -> sub-order becomes Shipped
        $this->actingAs($riderUser)->put(route('delivery.assignments.status', $assignment->id), [
            'status' => DeliveryAssignmentStatus::PickedUp->value,
        ])->assertRedirect();

        $this->assertSame(DeliveryAssignmentStatus::PickedUp, $assignment->fresh()->status);
        $this->assertSame(OrderStatusType::Shipped, $subOrder->fresh('status')->status->type);

        // Trying to deliver with less than COD amount fails validation
        $this->actingAs($riderUser)->put(route('delivery.assignments.status', $assignment->id), [
            'status' => DeliveryAssignmentStatus::Delivered->value,
            'collected_amount' => 500,
        ])->assertSessionHasErrors('collected_amount');

        // Delivered with full COD -> sub-order Delivered, order Paid, rider wallet credited 90
        $this->actingAs($riderUser)->put(route('delivery.assignments.status', $assignment->id), [
            'status' => DeliveryAssignmentStatus::Delivered->value,
            'collected_amount' => 1000,
        ])->assertRedirect();

        $this->assertSame(DeliveryAssignmentStatus::Delivered, $assignment->fresh()->status);
        $this->assertSame(1000.0, (float) $assignment->fresh()->collected_amount);
        $this->assertSame(OrderStatusType::Delivered, $subOrder->fresh('status')->status->type);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        $wallet = Wallet::query()->where('owner_type', 'user')->where('owner_id', $riderUser->id)->firstOrFail();
        $this->assertSame(90.0, (float) $wallet->balance);

        // Rider saves withdrawal method and requests 60 withdrawal
        $this->actingAs($riderUser)->post(route('delivery.withdrawals.methods.store'), [
            'type' => WithdrawalMethodType::Bkash->value,
            'details' => ['number' => '01711223344'],
        ])->assertRedirect();

        $method = WithdrawalMethod::query()
            ->where('owner_type', $riderUser->getMorphClass())
            ->where('owner_id', $riderUser->id)
            ->firstOrFail();

        $this->actingAs($riderUser)->post(route('delivery.withdrawals.store'), [
            'withdrawal_method_id' => $method->id,
            'amount' => 60,
        ])->assertRedirect();

        $this->assertSame(30.0, (float) $wallet->fresh()->balance);
        $this->actingAs($this->admin)->get(route('admin.delivery.withdrawals.index'))->assertOk();

        // Non-delivery user blocked from /delivery panel
        $this->actingAs($this->customer)->get(route('delivery.index'))->assertForbidden();
    }
}
