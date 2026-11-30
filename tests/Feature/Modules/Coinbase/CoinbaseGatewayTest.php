<?php

namespace Tests\Feature\Modules\Coinbase;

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

class CoinbaseGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Country $country;

    protected Product $product;

    protected string $webhookSecret = 'cb_wh_secret_123';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        PaymentGateway::query()->create([
            'code' => 'coinbase',
            'name' => 'Coinbase Commerce',
            'module' => 'Coinbase',
            'is_active' => true,
            'is_sandbox' => true,
            'credentials' => [
                'api_key' => 'cb_api_key_demo',
                'webhook_secret' => $this->webhookSecret,
            ],
            'sort_order' => 6,
        ]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->country = Country::query()->create([
            'name' => 'United States',
            'iso2' => 'US',
            'iso3' => 'USA',
            'phone_code' => '+1',
            'currency_code' => 'USD',
            'is_active' => true,
        ]);

        $this->product = Product::query()->create([
            'code' => 'CB0000000000001',
            'name' => 'Hardware Security Key',
            'slug' => 'hardware-security-key',
            'type' => ProductType::Simple,
            'sku' => 'CB-KEY',
            'regular_price' => 85,
            'min_price' => 85,
            'max_price' => 85,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_coinbase_charge_create_and_signed_webhook_confirmation_succeed(): void
    {
        Event::fake([PaymentSucceeded::class]);

        Http::fake([
            'https://api.commerce.coinbase.com/charges' => Http::response([
                'data' => [
                    'id' => 'cb-charge-uuid-100',
                    'code' => 'CB100XYZ',
                    'hosted_url' => 'https://commerce.coinbase.com/charges/CB100XYZ',
                ],
            ], 201),
            'https://api.commerce.coinbase.com/charges/cb-charge-uuid-100' => Http::response([
                'data' => [
                    'id' => 'cb-charge-uuid-100',
                    'code' => 'CB100XYZ',
                    'pricing' => ['local' => ['amount' => '85.00', 'currency' => 'USD']],
                    'timeline' => [['status' => 'NEW'], ['status' => 'COMPLETED']],
                ],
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
                'phone' => '+12025550199',
                'address_1' => '100 Main St',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'coinbase',
        ])->assertRedirect('https://commerce.coinbase.com/charges/CB100XYZ');

        $order = Order::query()->firstOrFail();

        $webhookPayload = json_encode([
            'event' => [
                'id' => 'evt-cb-1',
                'type' => 'charge:confirmed',
                'data' => [
                    'id' => 'cb-charge-uuid-100',
                    'code' => 'CB100XYZ',
                    'metadata' => ['order_number' => $order->number],
                    'pricing' => ['local' => ['amount' => '85.00', 'currency' => 'USD']],
                ],
            ],
        ], JSON_UNESCAPED_SLASHES);

        $signature = hash_hmac('sha256', (string) $webhookPayload, $this->webhookSecret);

        $this->call(
            'POST',
            route('payment.webhook', ['gateway' => 'coinbase']),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CC_WEBHOOK_SIGNATURE' => $signature,
            ],
            $webhookPayload
        )->assertOk()->assertJsonPath('status', 'completed');

        $order->refresh();
        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatusType::Processing, $order->status->type);
        $this->assertSame(PaymentRecordStatus::Succeeded, $payment->status);
        Event::assertDispatched(PaymentSucceeded::class);

        $refund = app(PaymentManager::class)->driver('coinbase')->refund($payment, 85.0);
        $this->assertTrue($refund->isFailed());
    }

    public function test_coinbase_rejects_invalid_webhook_signature_and_handles_callback_cancel(): void
    {
        Http::fake([
            'https://api.commerce.coinbase.com/charges' => Http::response([
                'data' => [
                    'id' => 'cb-charge-uuid-200',
                    'code' => 'CB200XYZ',
                    'hosted_url' => 'https://commerce.coinbase.com/charges/CB200XYZ',
                ],
            ], 201),
        ]);

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Sadia',
                'phone' => '+12025550199',
                'address_1' => '100 Main St',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'coinbase',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->postJson(route('payment.webhook', ['gateway' => 'coinbase']), [
            'event' => ['type' => 'charge:confirmed'],
        ], [
            'X-CC-Webhook-Signature' => 'invalid-hmac',
        ])->assertStatus(400);

        $this->actingAs($this->customer)
            ->get(route('payment.callback', [
                'gateway' => 'coinbase',
                'status' => 'cancel',
                'order' => $order->number,
            ]))
            ->assertRedirect(route('checkout.success', $order->number));

        $order->refresh();
        $this->assertSame(PaymentStatus::Failed, $order->payment_status);
    }
}
