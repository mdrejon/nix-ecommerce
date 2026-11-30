<?php

namespace Tests\Feature\Reviews;

use App\Enums\OrderStatusType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\ReviewStatus;
use App\Enums\StockStatus;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Sales\OrderService;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\GeoLocale\Models\Country;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUser;

    protected User $otherVendorUser;

    protected User $buyer;

    protected User $nonBuyer;

    protected Vendor $vendor;

    protected Vendor $otherVendor;

    protected Product $product;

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

        $this->buyer = User::factory()->create();
        $this->buyer->assignRole('customer');

        $this->nonBuyer = User::factory()->create();
        $this->nonBuyer->assignRole('customer');

        $this->vendor = Vendor::query()->create([
            'name' => 'Review Vendor',
            'slug' => 'review-vendor',
            'email' => 'rv@example.com',
            'status' => VendorStatus::Active,
        ]);
        $this->vendorUser = User::factory()->create();
        $this->vendorUser->assignRole('vendor');
        DB::table('vendor_user')->insert([
            'vendor_id' => $this->vendor->id,
            'user_id' => $this->vendorUser->id,
            'role' => VendorMemberRole::Owner->value,
        ]);

        $this->otherVendor = Vendor::query()->create([
            'name' => 'Other Vendor',
            'slug' => 'other-vendor',
            'email' => 'ov@example.com',
            'status' => VendorStatus::Active,
        ]);
        $this->otherVendorUser = User::factory()->create();
        $this->otherVendorUser->assignRole('vendor');
        DB::table('vendor_user')->insert([
            'vendor_id' => $this->otherVendor->id,
            'user_id' => $this->otherVendorUser->id,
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

        $this->product = Product::query()->create([
            'vendor_id' => $this->vendor->id,
            'code' => 'REV000000000001',
            'name' => 'Wireless Headphones',
            'slug' => 'wireless-headphones',
            'type' => ProductType::Simple,
            'sku' => 'REV-WH',
            'regular_price' => 300,
            'min_price' => 300,
            'max_price' => 300,
            'manage_stock' => true,
            'stock_qty' => 25,
            'stock_status' => StockStatus::InStock,
            'reviews_enabled' => true,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_only_verified_delivered_purchasers_can_review_and_moderation_updates_aggregates(): void
    {
        Storage::fake('public');

        // Buyer places order (initially pending)
        $this->actingAs($this->buyer)->post(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->buyer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Borna',
                'phone' => '+8801711111111',
                'address_1' => 'Banani',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'bank',
        ])->assertRedirect();

        $order = Order::query()->with('subOrders.items')->firstOrFail();
        $sub = $order->subOrders->firstOrFail();
        /** @var OrderItem $orderItem */
        $orderItem = $sub->items->firstOrFail();

        // Non-buyer gets 403
        $this->actingAs($this->nonBuyer)
            ->post(route('account.reviews.store'), [
                'order_item_id' => $orderItem->id,
                'rating' => 5,
                'title' => 'Fake review',
            ])
            ->assertForbidden();

        // Pending (not delivered) order cannot be reviewed -> 422
        $this->actingAs($this->buyer)
            ->post(route('account.reviews.store'), [
                'order_item_id' => $orderItem->id,
                'rating' => 5,
            ])
            ->assertStatus(422);

        // Deliver order
        $processing = OrderStatus::query()->where('type', OrderStatusType::Processing)->firstOrFail();
        $delivered = OrderStatus::query()->where('type', OrderStatusType::Delivered)->firstOrFail();
        app(OrderService::class)->changeSubOrderStatus($sub, $processing, $this->admin);
        app(OrderService::class)->changeSubOrderStatus($sub, $delivered, $this->admin);

        // Verified purchaser submits review with 2 images -> pending moderation, aggregates still 0
        $this->actingAs($this->buyer)
            ->post(route('account.reviews.store'), [
                'order_item_id' => $orderItem->id,
                'rating' => 5,
                'title' => 'Crystal clear audio',
                'comment' => 'Loved the bass and battery life.',
                'images' => [
                    UploadedFile::fake()->image('photo1.jpg', 200, 200),
                    UploadedFile::fake()->image('photo2.jpg', 200, 200),
                ],
            ])
            ->assertRedirect();

        $review = Review::query()->firstOrFail();
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertTrue($review->is_verified_purchase);
        $this->assertSame(2, $review->media->count());
        $this->assertSame(0, $this->product->fresh()->rating_count);

        // Duplicate review on same order_item_id blocked
        $this->actingAs($this->buyer)
            ->post(route('account.reviews.store'), [
                'order_item_id' => $orderItem->id,
                'rating' => 4,
            ])
            ->assertSessionHasErrors('order_item_id');

        // Admin approves review -> product & vendor aggregates update
        $this->actingAs($this->admin)
            ->post(route('admin.reviews.approve', $review))
            ->assertRedirect();

        $this->assertSame(ReviewStatus::Approved, $review->fresh()->status);
        $this->assertSame(1, $this->product->fresh()->rating_count);
        $this->assertSame(5.0, (float) $this->product->fresh()->rating_avg);
        $this->assertSame(1, $this->vendor->fresh()->rating_count);
        $this->assertSame(5.0, (float) $this->vendor->fresh()->rating_avg);

        // Storefront JSON endpoint returns approved review + star breakdown
        $this->getJson(route('products.reviews', ['slug' => $this->product->slug, 'rating' => 5]))
            ->assertOk()
            ->assertJsonPath('summary.avg', 5)
            ->assertJsonPath('summary.count', 1)
            ->assertJsonPath('summary.breakdown.5', 1)
            ->assertJsonCount(1, 'reviews.data');

        // Vendor replies to review; other vendor gets 403
        $this->actingAs($this->otherVendorUser)
            ->post(route('vendor.reviews.reply', $review), ['reply' => 'Sneaky'])
            ->assertForbidden();

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.reviews.reply', $review), ['reply' => 'Thank you for your feedback!'])
            ->assertRedirect();

        $this->assertSame('Thank you for your feedback!', $review->fresh()->reply);

        // Admin rejects review -> aggregates drop back to 0
        $this->actingAs($this->admin)
            ->post(route('admin.reviews.reject', $review))
            ->assertRedirect();

        $this->assertSame(0, $this->product->fresh()->rating_count);
        $this->assertSame(0.0, (float) $this->product->fresh()->rating_avg);
        $this->assertSame(0, $this->vendor->fresh()->rating_count);

        // Admin & vendor index pages render
        $this->actingAs($this->admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Reviews/Index'));

        $this->actingAs($this->vendorUser)
            ->get(route('vendor.reviews.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Vendor/Reviews/Index'));
    }
}
