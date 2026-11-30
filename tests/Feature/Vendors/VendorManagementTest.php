<?php

namespace Tests\Feature\Vendors;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\Vendors\VendorStatusChangedNotification;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class VendorManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_admin_creates_approves_suspends_and_soft_deletes_vendor_affecting_storefront_products(): void
    {
        Notification::fake();

        $this->actingAs($this->admin)->post(route('admin.vendors.store'), [
            'name' => 'Dhaka Electronics',
            'status' => VendorStatus::Pending->value,
            'commission_rate' => 12.5,
            'owner_name' => 'Karim Owner',
            'owner_email' => 'karim@shop.test',
            'owner_password' => 'SecretPass123!',
        ])->assertRedirect();

        $vendor = Vendor::query()->where('name', 'Dhaka Electronics')->firstOrFail();
        $owner = $vendor->ownerUser();

        $this->assertNotNull($owner);
        $this->assertTrue($owner->hasRole('vendor'));
        $this->assertSame(VendorStatus::Pending, $vendor->status);

        // Published product under pending vendor is hidden from storefront scope
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'code' => 'VND000000000001',
            'name' => 'Vendor TV',
            'type' => ProductType::Simple,
            'regular_price' => 25000,
            'min_price' => 25000,
            'max_price' => 25000,
            'status' => ProductStatus::Published,
        ]);

        $this->assertSame(0, Product::published()->where('id', $product->id)->count());

        // Approve vendor -> notification sent + product becomes visible
        $this->actingAs($this->admin)
            ->post(route('admin.vendors.approve', $vendor))
            ->assertRedirect();

        $vendor->refresh();
        $this->assertSame(VendorStatus::Active, $vendor->status);
        $this->assertNotNull($vendor->approved_at);
        Notification::assertSentTo($owner, VendorStatusChangedNotification::class);
        $this->assertSame(1, Product::published()->where('id', $product->id)->count());

        // Suspend vendor -> product hidden again
        $this->actingAs($this->admin)
            ->post(route('admin.vendors.suspend', $vendor), ['reason' => 'Compliance review'])
            ->assertRedirect();

        $this->assertSame(VendorStatus::Suspended, $vendor->fresh()->status);
        $this->assertSame(0, Product::published()->where('id', $product->id)->count());

        // Soft delete vendor -> still hidden
        $this->actingAs($this->admin)
            ->delete(route('admin.vendors.destroy', $vendor))
            ->assertRedirect(route('admin.vendors.index'));

        $this->assertSoftDeleted('vendors', ['id' => $vendor->id]);
        $this->assertSame(0, Product::published()->where('id', $product->id)->count());
    }

    public function test_vendor_panel_profile_staff_and_activity_log(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('vendor');

        $vendor = Vendor::query()->create([
            'name' => 'Style Loft',
            'status' => VendorStatus::Active,
        ]);
        $vendor->users()->attach($owner->id, ['role' => VendorMemberRole::Owner->value]);

        // Update shop profile & vacation mode
        $this->actingAs($owner)->put(route('vendor.profile.update'), [
            'name' => 'Style Loft BD',
            'description' => 'Updated shop bio',
            'vacation_mode' => true,
            'policies' => ['return' => '7 days'],
        ])->assertRedirect();

        $this->assertSame('Style Loft BD', $vendor->fresh()->name);
        $this->assertTrue((bool) app(SettingsRepository::class)->get('shop.vacation_mode', false, vendorId: $vendor->id));

        // Invite staff with scoped permissions
        $this->actingAs($owner)->post(route('vendor.staff.store'), [
            'name' => 'Shop Assistant',
            'email' => 'assistant@shop.test',
            'permissions' => ['vendor.products.view', 'vendor.orders.view'],
        ])->assertRedirect();

        $staff = User::query()->where('email', 'assistant@shop.test')->firstOrFail();
        $this->assertTrue($staff->hasRole('vendor-staff'));
        $this->assertTrue($staff->can('vendor.products.view'));
        $this->assertFalse($staff->can('vendor.withdrawals.create'));

        // Cannot remove shop owner
        $this->actingAs($owner)
            ->delete(route('vendor.staff.destroy', $owner))
            ->assertSessionHasErrors('staff');

        // Scoped vendor activity logs
        ActivityLog::query()->create([
            'user_id' => $owner->id,
            'vendor_id' => $vendor->id,
            'action' => 'shop.updated',
            'created_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('vendor.activity.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Activity/Index')
                ->where('items.data.0.action', 'shop.updated')
            );
    }
}
