<?php

namespace Tests\Feature\Modules\Paytm;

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
use Modules\Paytm\Services\PaytmChecksum;
use Tests\TestCase;

class PaytmGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Country $country;

    protected Product $product;

    protected string $merchantKey = 'bKMfNxPPf_QdZppa';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        PaymentGateway::query()->create([
            'code' => 'paytm',
            'name' => 'Paytm',
            'module' => 'Paytm',
            'is_active' => true,
            'is_sandbox' => true,
            'credentials' => [
                'merchant_id' => 'DIY12386817555501617',
                'merchant_key' => $this->merchantKey,
                'website' => 'WEBSTAGING',
                'channel_id' => 'WEB',
                'industry_type' => 'Retail',
            ],
            'sort_order' => 5,
        ]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->country = Country::query()->create([
            'name' => 'India',
            'iso2' => 'IN',
            'iso3' => 'IND',
            'phone_code' => '+91',
            'currency_code' => 'INR',
            'is_active' => true,
        ]);

        $this->product = Product::query()->create([
            'code' => 'PTM000000000001',
            'name' => 'Smart Fitness Band',
            'slug' => 'smart-fitness-band',
            'type' => ProductType::Simple,
            'sku' => 'PTM-BAND',
            'regular_price' => 250,
            'min_price' => 250,
            'max_price' => 250,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_paytm_initiate_callback_checksum_status_and_refund_succeed(): void
    {
        Event::fake([PaymentSucceeded::class]);

        Http::fake([
            'https://securegw-stage.paytm.in/theia/api/v1/initiateTransaction*' => Http::response([
                'body' => [
                    'resultInfo' => ['resultStatus' => 'S', 'resultCode' => '0000', 'resultMsg' => 'Success'],
                    'txnToken' => 'PTM-TOKEN-777',
                ],
            ], 200),
            'https://securegw-stage.paytm.in/v3/order/status' => Http::response([
                'body' => [
                    'resultInfo' => ['resultStatus' => 'TXN_SUCCESS', 'resultCode' => '01', 'resultMsg' => 'Txn Success'],
                    'txnId' => '20261129111212800110168',
                    'bankTxnId' => '1779207429',
                    'txnAmount' => '250.00',
                ],
            ], 200),
            'https://securegw-stage.paytm.in/refund/apply' => Http::response([
                'body' => [
                    'resultInfo' => ['resultStatus' => 'PENDING', 'resultCode' => '601', 'resultMsg' => 'Refund request was raised'],
                    'refundId' => 'PTM-REF-88',
                ],
            ], 200),
        ]);

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $checkoutRes = $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Aarav',
                'phone' => '+919876543210',
                'address_1' => 'MG Road',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'paytm',
        ]);

        $order = Order::query()->firstOrFail();
        $expectedRedirect = 'https://securegw-stage.paytm.in/theia/api/v1/showPaymentPage?'
            .http_build_query([
                'mid' => 'DIY12386817555501617',
                'orderId' => $order->number,
                'txnToken' => 'PTM-TOKEN-777',
            ]);
        $checkoutRes->assertRedirect($expectedRedirect);

        $callbackParams = [
            'ORDERID' => $order->number,
            'TXNID' => '20261129111212800110168',
            'TXNAMOUNT' => '250.00',
            'STATUS' => 'TXN_SUCCESS',
        ];
        $callbackParams['CHECKSUMHASH'] = PaytmChecksum::generateSignature($callbackParams, $this->merchantKey);

        $this->actingAs($this->customer)
            ->post(route('payment.callback', ['gateway' => 'paytm']), $callbackParams)
            ->assertRedirect(route('checkout.success', $order->number));

        $order->refresh();
        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatusType::Processing, $order->status->type);
        $this->assertSame(PaymentRecordStatus::Succeeded, $payment->status);
        $this->assertSame('20261129111212800110168', $payment->payload['txn_id']);
        Event::assertDispatched(PaymentSucceeded::class);

        $refund = app(PaymentManager::class)->driver('paytm')->refund($payment, 250.0);
        $this->assertTrue($refund->isCompleted());
        $this->assertSame('PTM-REF-88', $refund->gatewayReference);
    }

    public function test_paytm_bad_checksum_and_invalid_webhook_are_rejected(): void
    {
        Http::fake([
            'https://securegw-stage.paytm.in/theia/api/v1/initiateTransaction*' => Http::response([
                'body' => [
                    'resultInfo' => ['resultStatus' => 'S', 'resultCode' => '0000', 'resultMsg' => 'Success'],
                    'txnToken' => 'PTM-TOKEN-BAD',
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
                'first_name' => 'Aarav',
                'phone' => '+919876543210',
                'address_1' => 'MG Road',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'paytm',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->customer)
            ->post(route('payment.callback', ['gateway' => 'paytm']), [
                'ORDERID' => $order->number,
                'TXNID' => 'FAKE-TXN',
                'STATUS' => 'TXN_SUCCESS',
                'CHECKSUMHASH' => 'tampered-checksum',
            ])
            ->assertRedirect(route('checkout.success', $order->number));

        $order->refresh();
        $this->assertSame(PaymentStatus::Failed, $order->payment_status);

        $this->postJson(route('payment.webhook', ['gateway' => 'paytm']), [
            'head' => ['signature' => 'bad-sig'],
            'body' => ['orderId' => $order->number, 'resultInfo' => ['resultStatus' => 'TXN_SUCCESS']],
        ])->assertStatus(400);
    }
}
