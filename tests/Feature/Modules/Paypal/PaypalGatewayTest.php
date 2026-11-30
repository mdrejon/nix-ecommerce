<?php

namespace Tests\Feature\Modules\Paypal;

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

class PaypalGatewayTest extends TestCase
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
            'code' => 'paypal',
            'name' => 'PayPal',
            'module' => 'Paypal',
            'is_active' => true,
            'is_sandbox' => true,
            'credentials' => [
                'client_id' => 'pp_client_demo',
                'client_secret' => 'pp_secret_demo',
                'webhook_id' => 'WH-DEMO-123',
            ],
            'sort_order' => 4,
        ]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'USD',
            'is_active' => true,
        ]);

        $this->product = Product::query()->create([
            'code' => 'PP0000000000001',
            'name' => 'Studio Microphone',
            'slug' => 'studio-microphone',
            'type' => ProductType::Simple,
            'sku' => 'PP-MIC',
            'regular_price' => 120,
            'min_price' => 120,
            'max_price' => 120,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_paypal_create_approve_capture_and_refund_succeed(): void
    {
        Event::fake([PaymentSucceeded::class]);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'pp_tok_abc',
            ], 200),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'PP-ORD-100',
                'status' => 'CREATED',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PP-ORD-100'],
                ],
            ], 201),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/PP-ORD-100/capture' => Http::response([
                'id' => 'PP-ORD-100',
                'status' => 'COMPLETED',
                'purchase_units' => [
                    [
                        'payments' => [
                            'captures' => [
                                [
                                    'id' => 'CAP-900',
                                    'status' => 'COMPLETED',
                                    'amount' => ['currency_code' => 'BDT', 'value' => '120.00'],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 201),
            'https://api-m.sandbox.paypal.com/v2/payments/captures/CAP-900/refund' => Http::response([
                'id' => 'PP-REF-1',
                'status' => 'COMPLETED',
            ], 201),
        ]);

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Rashed',
                'phone' => '+8801711111111',
                'address_1' => 'Banani',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'paypal',
        ])->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=PP-ORD-100');

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->customer)
            ->get(route('payment.callback', [
                'gateway' => 'paypal',
                'status' => 'success',
                'token' => 'PP-ORD-100',
                'order' => $order->number,
            ]))
            ->assertRedirect(route('checkout.success', $order->number));

        $order->refresh();
        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatusType::Processing, $order->status->type);
        $this->assertSame(PaymentRecordStatus::Succeeded, $payment->status);
        $this->assertSame('CAP-900', $payment->payload['capture_id']);
        Event::assertDispatched(PaymentSucceeded::class);

        $refund = app(PaymentManager::class)->driver('paypal')->refund($payment, 120.0);
        $this->assertTrue($refund->isCompleted());
        $this->assertSame('PP-REF-1', $refund->gatewayReference);
    }

    public function test_paypal_declined_capture_and_invalid_webhook_do_not_mark_paid(): void
    {
        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'pp_tok_abc',
            ], 200),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'PP-ORD-DECLINE',
                'status' => 'CREATED',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PP-ORD-DECLINE'],
                ],
            ], 201),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/PP-ORD-DECLINE/capture' => Http::response([
                'name' => 'UNPROCESSABLE_ENTITY',
                'message' => 'The requested action could not be performed.',
                'details' => [['issue' => 'INSTRUMENT_DECLINED']],
            ], 422),
            'https://api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response([
                'verification_status' => 'FAILURE',
            ], 200),
        ]);

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Rashed',
                'phone' => '+8801711111111',
                'address_1' => 'Banani',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'paypal',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->customer)
            ->get(route('payment.callback', [
                'gateway' => 'paypal',
                'status' => 'success',
                'token' => 'PP-ORD-DECLINE',
                'order' => $order->number,
            ]))
            ->assertRedirect(route('checkout.success', $order->number));

        $order->refresh();
        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

        $this->assertSame(PaymentStatus::Failed, $order->payment_status);
        $this->assertSame(PaymentRecordStatus::Failed, $payment->status);

        // Webhook with verification FAILURE -> 400
        $this->postJson(route('payment.webhook', 'paypal'), [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => ['status' => 'COMPLETED'],
        ], [
            'PAYPAL-TRANSMISSION-SIG' => 'bad',
            'PAYPAL-TRANSMISSION-ID' => 'tid-1',
        ])->assertStatus(400);
    }
}
