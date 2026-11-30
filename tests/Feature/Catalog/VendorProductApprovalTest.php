<?php

namespace Tests\Feature\Catalog;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\Catalog\ProductApprovalNotification;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class VendorProductApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendor1User;

    protected User $vendor2User;

    protected Vendor $vendor1;

    protected Vendor $vendor2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->vendor1User = User::factory()->create();
        $this->vendor1User->assignRole('vendor');
        $this->vendor1 = Vendor::query()->create(['name' => 'Alpha Shop', 'status' => VendorStatus::Active]);
        $this->vendor1->users()->attach($this->vendor1User->id, ['role' => VendorMemberRole::Owner->value]);

        $this->vendor2User = User::factory()->create();
        $this->vendor2User->assignRole('vendor');
        $this->vendor2 = Vendor::query()->create(['name' => 'Beta Shop', 'status' => VendorStatus::Active]);
        $this->vendor2->users()->attach($this->vendor2User->id, ['role' => VendorMemberRole::Owner->value]);
    }

    public function test_vendor_product_requires_approval_and_cannot_touch_other_vendors(): void
    {
        Notification::fake();

        $settings = app(SettingsRepository::class);
        $settings->set('product.require_approval', true);
        $settings->set('product.reapprove_on_edit', true);

        // Vendor 1 submits a product trying to publish & spoof vendor_id/is_featured
        $this->actingAs($this->vendor1User)->post(route('vendor.products.store'), [
            'vendor_id' => $this->vendor2->id,
            'is_featured' => true,
            'name' => 'Handloom Panjabi',
            'type' => ProductType::Simple->value,
            'regular_price' => 1800,
            'manage_stock' => true,
            'stock_qty' => 10,
            'status' => ProductStatus::Published->value,
        ])->assertRedirect();

        $product = Product::query()->where('name', 'Handloom Panjabi')->firstOrFail();

        $this->assertSame($this->vendor1->id, $product->vendor_id);
        $this->assertFalse($product->is_featured);
        $this->assertSame(ProductStatus::PendingReview, $product->status);

        // Vendor 2 cannot see or edit Vendor 1's product
        $this->actingAs($this->vendor2User)
            ->get(route('vendor.products.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('items.data', 0));

        $this->actingAs($this->vendor2User)
            ->get(route('vendor.products.edit', $product->code))
            ->assertForbidden();

        // Admin views pending list and approves -> notification sent
        $this->actingAs($this->admin)
            ->get(route('admin.products.pending'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Products/Pending')
                ->where('items.data.0.code', $product->code)
            );

        $this->actingAs($this->admin)
            ->post(route('admin.products.approve', $product->code))
            ->assertRedirect();

        $this->assertSame(ProductStatus::Published, $product->fresh()->status);
        Notification::assertSentTo($this->vendor1User, ProductApprovalNotification::class);

        // Editing sensitive price triggers re-approval -> back to pending_review
        $this->actingAs($this->vendor1User)->put(route('vendor.products.update', $product->code), [
            'name' => 'Handloom Panjabi',
            'type' => ProductType::Simple->value,
            'regular_price' => 2200,
            'manage_stock' => true,
            'stock_qty' => 10,
            'status' => ProductStatus::Published->value,
        ])->assertRedirect();

        $this->assertSame(ProductStatus::PendingReview, $product->fresh()->status);

        // Admin rejects with reason -> notification sent
        $this->actingAs($this->admin)
            ->post(route('admin.products.reject', $product->code), ['reason' => 'Unclear price increase'])
            ->assertRedirect();

        $this->assertSame(ProductStatus::Rejected, $product->fresh()->status);
        $this->assertSame('Unclear price increase', $product->fresh()->rejection_reason);
    }
}
