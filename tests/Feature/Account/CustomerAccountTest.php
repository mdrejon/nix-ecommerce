<?php

namespace Tests\Feature\Account;

use App\Enums\Gender;
use App\Enums\OrderStatusType;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\TransactionType;
use App\Models\Address;
use App\Models\DownloadPermission;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\ProductDownload;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\TemplatedNotification;
use App\Services\Finance\WalletService;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\GeoLocale\Models\Country;
use Modules\MediaManager\Services\MediaService;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected User $customerA;

    protected User $customerB;

    protected Country $country;

    protected Vendor $vendor;

    protected Product $digitalProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        $this->customerA = User::factory()->create([
            'password' => Hash::make('Password123!'),
        ]);
        $this->customerA->assignRole('customer');

        $this->customerB = User::factory()->create();
        $this->customerB->assignRole('customer');

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
        ]);

        $this->vendor = Vendor::query()->create([
            'name' => 'Digital Books',
            'slug' => 'digital-books',
            'email' => 'books@example.com',
            'status' => 'active',
        ]);

        $this->digitalProduct = Product::query()->create([
            'vendor_id' => $this->vendor->id,
            'code' => 'DIG000000000001',
            'name' => 'Laravel Guide PDF',
            'slug' => 'laravel-guide-pdf',
            'type' => ProductType::Simple,
            'sku' => 'DIG-PDF-1',
            'regular_price' => 50,
            'min_price' => 50,
            'max_price' => 50,
            'manage_stock' => false,
            'stock_qty' => 0,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'is_virtual' => true,
            'is_downloadable' => true,
        ]);
    }

    public function test_customer_cannot_access_another_customers_order_address_or_download(): void
    {
        Storage::fake('public');

        $pending = OrderStatus::query()->where('type', OrderStatusType::Pending->value)->firstOrFail();

        $orderA = Order::query()->create([
            'number' => 'NIX-ACC-100',
            'user_id' => $this->customerA->id,
            'customer_name' => $this->customerA->name,
            'customer_email' => $this->customerA->email,
            'order_status_id' => $pending->id,
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => 'stripe',
            'currency' => 'BDT',
            'exchange_rate' => 1,
            'subtotal' => 50,
            'grand_total' => 50,
            'paid_total' => 50,
            'placed_at' => now(),
            'paid_at' => now(),
        ]);

        $subOrderA = SubOrder::query()->create([
            'order_id' => $orderA->id,
            'vendor_id' => $this->vendor->id,
            'number' => 'NIX-ACC-100-1',
            'order_status_id' => $pending->id,
            'subtotal' => 50,
            'grand_total' => 50,
        ]);

        $itemA = OrderItem::query()->create([
            'order_id' => $orderA->id,
            'sub_order_id' => $subOrderA->id,
            'vendor_id' => $this->vendor->id,
            'product_id' => $this->digitalProduct->id,
            'product_name' => $this->digitalProduct->name,
            'sku' => $this->digitalProduct->sku,
            'qty' => 1,
            'unit_price' => 50,
            'subtotal' => 50,
            'total' => 50,
            'is_digital' => true,
        ]);

        $file = UploadedFile::fake()->create('guide.pdf', 10, 'application/pdf');
        $media = app(MediaService::class)->store($file, userId: $this->customerA->id);

        $download = ProductDownload::query()->create([
            'product_id' => $this->digitalProduct->id,
            'name' => 'Laravel Guide',
            'media_id' => $media->id,
            'download_limit' => 2,
        ]);

        $token = Str::random(40);
        $permission = DownloadPermission::query()->create([
            'order_item_id' => $itemA->id,
            'user_id' => $this->customerA->id,
            'product_download_id' => $download->id,
            'token' => $token,
            'downloads_remaining' => 2,
            'download_count' => 0,
            'expires_at' => now()->addDays(7),
        ]);

        $addressA = Address::query()->create([
            'user_id' => $this->customerA->id,
            'first_name' => 'Owner',
            'phone' => '+8801711000001',
            'address_1' => 'House 10',
            'country_id' => $this->country->id,
        ]);

        // Guest redirected
        $this->get(route('account.dashboard'))->assertRedirect(route('login'));

        // Customer B blocked on Customer A order, invoice, cancel
        $this->actingAs($this->customerB)->get(route('account.orders.show', $orderA->number))->assertForbidden();
        $this->actingAs($this->customerB)->get(route('account.orders.invoice', $orderA->number))->assertForbidden();
        $this->actingAs($this->customerB)->post(route('account.orders.cancel', $orderA->number))->assertForbidden();

        // Customer B blocked on Customer A address edit, delete, default
        $this->actingAs($this->customerB)->put(route('account.addresses.update', $addressA), [
            'first_name' => 'Hack',
            'phone' => '+8801999999999',
            'address_1' => 'Other',
            'country_id' => $this->country->id,
        ])->assertForbidden();
        $this->actingAs($this->customerB)->delete(route('account.addresses.destroy', $addressA))->assertForbidden();
        $this->actingAs($this->customerB)->post(route('account.addresses.default', $addressA), ['type' => 'shipping'])->assertForbidden();

        // Customer B blocked on Customer A download token
        $this->actingAs($this->customerB)->get(route('account.downloads.download', $token))->assertForbidden();

        // Customer A can download twice, third download blocked once limit exhausted
        $this->actingAs($this->customerA)->get(route('account.downloads.index'))->assertOk();
        $this->actingAs($this->customerA)->get(route('account.downloads.download', $token))->assertDownload('Laravel Guide.pdf');

        $permission->refresh();
        $this->assertSame(1, $permission->downloads_remaining);
        $this->assertSame(1, $permission->download_count);

        $this->actingAs($this->customerA)->get(route('account.downloads.download', $token))->assertDownload('Laravel Guide.pdf');
        $this->actingAs($this->customerA)->get(route('account.downloads.download', $token))->assertForbidden();
    }

    public function test_account_dashboard_addresses_notifications_wallet_profile_and_delete_guard(): void
    {
        Storage::fake('public');
        Mail::fake();

        app(WalletService::class)->credit($this->customerA, 250.0, TransactionType::Refund, 'Refund credit');
        $this->customerA->notifyNow(new TemplatedNotification('order_placed', ['database'], ['order_number' => 'NIX-1']));

        $this->actingAs($this->customerA)->get(route('account.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('counts.unread_notifications', 1)
                ->where('wallet.balance', 250));

        // Address CRUD + default toggle
        $this->actingAs($this->customerA)->post(route('account.addresses.store'), [
            'label' => 'Home',
            'first_name' => 'Amina',
            'phone' => '+8801711111111',
            'address_1' => 'Road 5, Dhanmondi',
            'country_id' => $this->country->id,
            'is_default_shipping' => true,
        ])->assertRedirect();

        $addr1 = Address::query()->where('user_id', $this->customerA->id)->firstOrFail();

        $this->actingAs($this->customerA)->post(route('account.addresses.store'), [
            'label' => 'Office',
            'first_name' => 'Amina',
            'phone' => '+8801711111112',
            'address_1' => 'Gulshan 2',
            'country_id' => $this->country->id,
        ])->assertRedirect();

        $addr2 = Address::query()->where('user_id', $this->customerA->id)->latest('id')->firstOrFail();

        $this->actingAs($this->customerA)->post(route('account.addresses.default', $addr2), [
            'type' => 'shipping',
        ])->assertRedirect();

        $this->assertFalse($addr1->fresh()->is_default_shipping);
        $this->assertTrue($addr2->fresh()->is_default_shipping);

        // Notifications mark as read & wallet & reviews pages render
        $this->actingAs($this->customerA)->get(route('account.notifications.index'))->assertOk();
        $this->actingAs($this->customerA)->post(route('account.notifications.mark-as-read'))->assertRedirect();
        $this->assertSame(0, $this->customerA->fresh()->unreadNotifications()->count());

        $this->actingAs($this->customerA)->get(route('account.wallet.index'))->assertOk();
        $this->actingAs($this->customerA)->get(route('account.reviews.index'))->assertOk();

        // Profile + avatar + password update
        $this->actingAs($this->customerA)->put(route('account.profile.update'), [
            'name' => 'Amina Rahman',
            'gender' => Gender::Female->value,
            'birthday' => '1995-04-12',
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ])->assertRedirect();

        $this->customerA->refresh();
        $this->assertSame('Amina Rahman', $this->customerA->name);
        $this->assertNotNull($this->customerA->avatar_id);

        $this->actingAs($this->customerA)->put(route('account.password.update'), [
            'current_password' => 'Password123!',
            'password' => 'NewSecret456!',
            'password_confirmation' => 'NewSecret456!',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('NewSecret456!', $this->customerA->fresh()->password));

        // Account deletion blocked when an open order exists
        $pending = OrderStatus::query()->where('type', OrderStatusType::Pending->value)->firstOrFail();
        $order = Order::query()->create([
            'number' => 'NIX-OPEN-1',
            'user_id' => $this->customerA->id,
            'customer_name' => $this->customerA->name,
            'customer_email' => $this->customerA->email,
            'order_status_id' => $pending->id,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => 'cod',
            'currency' => 'BDT',
            'exchange_rate' => 1,
            'subtotal' => 100,
            'grand_total' => 100,
            'placed_at' => now(),
        ]);

        $this->actingAs($this->customerA)->delete(route('account.destroy'), [
            'current_password' => 'NewSecret456!',
        ])->assertSessionHasErrors('account');

        // Once order is delivered, account soft-deletes & anonymizes cleanly
        $delivered = OrderStatus::query()->where('type', OrderStatusType::Delivered->value)->firstOrFail();
        $order->update(['order_status_id' => $delivered->id]);

        $this->actingAs($this->customerA)->delete(route('account.destroy'), [
            'current_password' => 'NewSecret456!',
        ])->assertRedirect(route('home'));

        $this->assertSoftDeleted('users', ['id' => $this->customerA->id]);
        $this->assertSame('Deleted User #'.$this->customerA->id, User::withTrashed()->findOrFail($this->customerA->id)->name);
    }
}
