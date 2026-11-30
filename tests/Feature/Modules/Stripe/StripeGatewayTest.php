<?php

namespace Tests\Feature\Modules\Stripe;

use App\Enums\OrderStatusType;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Events\Payments\PaymentSucceeded;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\GeoLocale\Models\Country;
use Tests\TestCase;

class StripeGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Country $country;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        PaymentGateway::query()->create([
            'code' => 'stripe',
            'name' => 'Stripe',
            'module' => 'Stripe',
            'is_active' => true,
            'is_sandbox' => true,
            'credentials' => [
                'publishable_key' => 'pk_test_demo',
                'secret_key' => 'sk_test_demo',
                'webhook_secret' => 'whsec_demo',
            ],
            'sort_order' => 3,
        ]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
        ]);

        $this->product = Product::query()->create([
            'code' => 'STR000000000001',
            'name' => 'Mechanical Keyboard',
            'slug' => 'mechanical-keyboard',
            'type' => ProductType::Simple,
            'sku' => 'STR-KB',
            'regular_price' => 400,
            'min_price' => 400,
            'max_price' => 400,
            'manage_stock' => true,
            'stock_qty' => 15,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_stripe_checkout_success_and_refund(): void
    {
        Event::fake([PaymentSucceeded::class]);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_123',
                'url' => 'https://checkout.stripe.com/pay/cs_test_123',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_123' => Http::response([
                'id' => 'cs_test_123',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_999',
                'amount_total' => 40000,
            ], 200),
            'https://api.stripe.com/v1/refunds' => Http::response([
                'id' => 're_test_111',
                'status' => 'succeeded',
            ], 200),
        ]);

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Sadia',
                'phone' => '+8801711111111',
                'address_1' => 'Gulshan',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'stripe',
        ])->assertRedirect('https://checkout.stripe.com/pay/cs_test_123');

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->customer)
            ->get(route('payment.callback', [
                'gateway' => 'stripe',
                'status' => 'success',
                'session_id' => 'cs_test_123',
                'order' => $order->number,
            ]))
            ->assertRedirect(route('checkout.success', $order->number));

        $order->refresh();
        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatusType::Processing, $order->status->type);
        $this->assertSame(PaymentRecordStatus::Succeeded, $payment->status);
        $this->assertSame('pi_test_999', $payment->payload['payment_intent']);
        Event::assertDispatched(PaymentSucceeded::class);

        $refundResult = app(PaymentManager::class)->driver('stripe')->refund($payment, 400.0);
        $this->assertTrue($refundResult->isCompleted());
        $this->assertSame('re_test_111', $refundResult->gatewayReference);
    }

    public function test_stripe_cancel_and_api_failure_keep_order_unpaid(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_cancel',
                'url' => 'https://checkout.stripe.com/pay/cs_test_cancel',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_unpaid' => Http::response([
                'id' => 'cs_test_unpaid',
                'payment_status' => 'unpaid',
            ], 200),
        ]);

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Sadia',
                'phone' => '+8801711111111',
                'address_1' => 'Gulshan',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'stripe',
        ])->assertRedirect('https://checkout.stripe.com/pay/cs_test_cancel');

        $order = Order::query()->firstOrFail();

        // Customer cancels on Stripe hosted page
        $this->actingAs($this->customer)
            ->get(route('payment.callback', [
                'gateway' => 'stripe',
                'status' => 'cancel',
                'session_id' => 'cs_test_cancel',
                'order' => $order->number,
            ]))
            ->assertRedirect(route('checkout.success', $order->number));

        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);

        // Even if customer visits callback?status=success with an unpaid session, API verification rejects it
        $this->actingAs($this->customer)
            ->get(route('payment.callback', [
                'gateway' => 'stripe',
                'status' => 'success',
                'session_id' => 'cs_test_unpaid',
                'order' => $order->number,
            ]))
            ->assertRedirect(route('checkout.success', $order->number));

        $this->assertNotSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_stripe_webhook_verifies_signature_api_session_and_handles_duplicates(): void
    {
        Event::fake([PaymentSucceeded::class]);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_wh_123',
                'url' => 'https://checkout.stripe.com/pay/cs_wh_123',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_wh_123' => Http::response([
                'id' => 'cs_wh_123',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_wh_123',
                'amount_total' => 40000,
            ], 200),
        ]);

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Sadia',
                'phone' => '+8801711111111',
                'address_1' => 'Gulshan',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'stripe',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $payload = json_encode([
            'id' => 'evt_1',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_wh_123',
                    'client_reference_id' => $order->number,
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        // Invalid signature -> 400
        $this->call('POST', route('payment.webhook', 'stripe'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => 't=1700000000,v1=invalid',
        ], $payload)->assertStatus(400);

        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);

        // Valid signature -> 200 + paid
        $ts = (string) time();
        $sig = hash_hmac('sha256', $ts.'.'.$payload, 'whsec_demo');
        $header = "t={$ts},v1={$sig}";

        $this->call('POST', route('payment.webhook', 'stripe'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $header,
        ], $payload)->assertOk();

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        // Duplicate webhook is idempotent (still 200, PaymentSucceeded fired once)
        $this->call('POST', route('payment.webhook', 'stripe'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $header,
        ], $payload)->assertOk();

        Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
    }
}
