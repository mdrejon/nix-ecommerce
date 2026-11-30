<?php

namespace Tests\Feature\Modules\Subscription;

use App\Contracts\PaymentGateway as PaymentGatewayContract;
use App\Enums\PaymentRecordStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\SubscriptionInterval;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Enums\VendorSubscriptionStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentResult;
use App\Services\Sales\CheckoutService;
use App\Services\Storefront\CartService;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia;
use Modules\Subscription\Models\SubscriptionPlan;
use Modules\Subscription\Models\VendorSubscription;
use Tests\TestCase;

class SubscriptionModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUser;

    protected User $customer;

    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(OrderStatusSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->vendorUser = User::factory()->create();
        $this->vendorUser->assignRole('vendor');

        $this->vendor = Vendor::query()->create([
            'name' => 'Sub Shop',
            'status' => VendorStatus::Active,
            'commission_rate' => 15.0,
        ]);
        $this->vendor->users()->attach($this->vendorUser->id, ['role' => VendorMemberRole::Owner->value]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');
    }

    public function test_subscription_plans_gateway_payment_product_limit_commission_override_and_expiry(): void
    {
        // 1. Admin creates and updates subscription plans + grace period setting
        $this->actingAs($this->admin)->post(route('admin.subscriptions.plans.store'), [
            'name' => 'Starter',
            'price' => 499,
            'interval' => SubscriptionInterval::Monthly->value,
            'duration_days' => 30,
            'product_limit' => 2,
            'commission_rate' => 5.0,
            'features' => ['2 products', '5% commission'],
            'is_active' => true,
            'sort_order' => 1,
        ])->assertRedirect();

        $this->actingAs($this->admin)->post(route('admin.subscriptions.plans.store'), [
            'name' => 'Temporary Plan',
            'price' => 0,
            'interval' => SubscriptionInterval::Monthly->value,
            'duration_days' => 30,
            'is_active' => true,
        ])->assertRedirect();

        $starter = SubscriptionPlan::query()->where('slug', 'starter')->firstOrFail();
        $temp = SubscriptionPlan::query()->where('slug', 'temporary-plan')->firstOrFail();

        $this->actingAs($this->admin)
            ->delete(route('admin.subscriptions.plans.destroy', $temp))
            ->assertRedirect();
        $this->assertDatabaseMissing('subscription_plans', ['id' => $temp->id]);

        $this->actingAs($this->admin)
            ->put(route('admin.subscriptions.settings.update'), [
                'grace_period_days' => 3,
                'require_subscription' => true,
            ])
            ->assertRedirect();

        // Blocked before subscribing when require_subscription = true
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.products.store'), $this->productPayload('Blocked Without Plan'))
            ->assertSessionHasErrors('subscription');

        // 2. Register a test gateway + initiate paid subscription + confirm via callback
        $this->registerFakeRedirectGateway();

        $this->actingAs($this->vendorUser)
            ->get(route('vendor.subscription.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('plans', 1));

        $subscribeResponse = $this->actingAs($this->vendorUser)
            ->post(route('vendor.subscription.subscribe'), [
                'plan_id' => $starter->id,
                'payment_method' => 'sub_mock',
            ]);

        $subscribeResponse->assertRedirect('https://gateway.test/pay/SUB-MOCK-REF');

        $subscription = VendorSubscription::query()->where('vendor_id', $this->vendor->id)->latest('id')->firstOrFail();
        $this->assertSame(VendorSubscriptionStatus::Pending, $subscription->status);
        $this->assertNotNull($subscription->payment_id);

        // Payment callback completes standalone payment and activates subscription
        $this->get(route('payment.callback', ['gateway' => 'sub_mock', 'ref' => 'SUB-MOCK-REF', 'status' => 'paid']))
            ->assertRedirect(route('vendor.subscription.index'));

        $subscription->refresh();
        $payment = Payment::query()->findOrFail($subscription->payment_id);
        $this->assertSame(PaymentRecordStatus::Succeeded, $payment->status);
        $this->assertSame(VendorSubscriptionStatus::Active, $subscription->status);

        // Cannot delete plan that has subscribers
        $this->actingAs($this->admin)
            ->delete(route('admin.subscriptions.plans.destroy', $starter))
            ->assertSessionHasErrors('plan');

        // 3. Product limit enforced (limit = 2)
        app(SettingsRepository::class)->set('product.require_approval', false);

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.products.store'), $this->productPayload('Plan Item 1'))
            ->assertRedirect();
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.products.store'), $this->productPayload('Plan Item 2'))
            ->assertRedirect();
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.products.store'), $this->productPayload('Plan Item 3'))
            ->assertSessionHasErrors('subscription');

        // 4. Commission override applied at checkout (plan 5% overrides vendor 15%)
        $product = Product::query()->where('name', 'Plan Item 1')->firstOrFail();
        $this->actingAs($this->customer);
        $cart = app(CartService::class);
        $cartItem = $cart->add($product, null, 1);
        $order = app(CheckoutService::class)->place([
            'payment_method' => 'cod',
            'shipping_address' => [
                'name' => 'Buyer',
                'phone' => '01700000000',
                'line1' => 'House 1',
                'city' => 'Dhaka',
                'country' => 'BD',
            ],
        ], $cartItem->cart, $this->customer);

        $subOrder = SubOrder::query()->where('order_id', $order->id)->firstOrFail();
        $orderItem = OrderItem::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertEquals(5.0, (float) $orderItem->commission_rate);
        $this->assertEquals(50.0, (float) $subOrder->commission_total);

        // 5. Expiry job transitions into grace period (still allows products) then expired (blocks products)
        $subscription->forceFill(['ends_at' => now()->subDay()])->save();
        $this->artisan('subscriptions:expire')->assertExitCode(0);
        $subscription->refresh();
        $this->assertSame(VendorSubscriptionStatus::GracePeriod, $subscription->status);

        // Past grace period (4 days ago vs 3 day grace)
        $subscription->forceFill(['ends_at' => now()->subDays(4)])->save();
        $this->artisan('subscriptions:expire')->assertExitCode(0);
        $subscription->refresh();
        $this->assertSame(VendorSubscriptionStatus::Expired, $subscription->status);

        // Remove existing products so limit isn't the reason; expiry must block
        Product::query()->where('vendor_id', $this->vendor->id)->delete();

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.products.store'), $this->productPayload('After Expiry Item'))
            ->assertSessionHasErrors('subscription');
    }

    /**
     * @return array<string, mixed>
     */
    protected function productPayload(string $name): array
    {
        return [
            'name' => $name,
            'type' => ProductType::Simple->value,
            'regular_price' => 1000,
            'manage_stock' => true,
            'stock_qty' => 10,
            'status' => ProductStatus::Published->value,
        ];
    }

    protected function registerFakeRedirectGateway(): void
    {
        PaymentGateway::query()->create([
            'code' => 'sub_mock',
            'name' => 'Mock Gateway',
            'is_active' => true,
            'is_sandbox' => true,
        ]);

        app(PaymentManager::class)->register(new class implements PaymentGatewayContract
        {
            public function code(): string
            {
                return 'sub_mock';
            }

            public function name(): string
            {
                return 'Mock Gateway';
            }

            public function credentialFields(): array
            {
                return [];
            }

            public function isAvailable(Order $order): bool
            {
                return true;
            }

            public function initiate(Order $order): PaymentResult
            {
                return PaymentResult::redirect(
                    redirectUrl: 'https://gateway.test/pay/SUB-MOCK-REF',
                    gatewayReference: 'SUB-MOCK-REF',
                    orderNumber: $order->number,
                );
            }

            public function handleCallback(Request $request): PaymentResult
            {
                return PaymentResult::completed(
                    gatewayReference: (string) $request->query('ref'),
                );
            }

            public function handleWebhook(Request $request): PaymentResult
            {
                return PaymentResult::pending();
            }

            public function refund(Payment $payment, float $amount): PaymentResult
            {
                return PaymentResult::completed();
            }
        });
    }
}
