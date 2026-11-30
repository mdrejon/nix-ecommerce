<?php

namespace Modules\Paytm\Services;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentSignatureException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PaytmGateway implements PaymentGateway
{
    public const CODE = 'paytm';

    public function code(): string
    {
        return self::CODE;
    }

    public function name(): string
    {
        return 'Paytm';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function credentialFields(): array
    {
        return [
            ['key' => 'merchant_id', 'label' => 'Merchant ID (MID)', 'type' => 'text', 'required' => true],
            ['key' => 'merchant_key', 'label' => 'Merchant Key', 'type' => 'password', 'required' => true],
            ['key' => 'website', 'label' => 'Website Name', 'type' => 'text', 'required' => true],
            ['key' => 'channel_id', 'label' => 'Channel ID', 'type' => 'text', 'required' => false],
            ['key' => 'industry_type', 'label' => 'Industry Type', 'type' => 'text', 'required' => false],
        ];
    }

    public function isAvailable(Order $order): bool
    {
        $creds = $this->credentials();

        return trim((string) ($creds['merchant_id'] ?? '')) !== ''
            && trim((string) ($creds['merchant_key'] ?? '')) !== ''
            && trim((string) ($creds['website'] ?? '')) !== '';
    }

    public function initiate(Order $order): PaymentResult
    {
        $creds = $this->credentials();
        $mid = trim((string) ($creds['merchant_id'] ?? ''));
        $merchantKey = trim((string) ($creds['merchant_key'] ?? ''));
        $website = trim((string) ($creds['website'] ?? 'WEBSTAGING'));

        if ($mid === '' || $merchantKey === '') {
            return PaymentResult::failed(__('Paytm credentials are not configured.'), orderNumber: $order->number);
        }

        $charged = round((float) $order->grand_total * max(0.000001, (float) $order->exchange_rate), 2);
        $body = [
            'requestType' => 'Payment',
            'mid' => $mid,
            'websiteName' => $website,
            'orderId' => $order->number,
            'callbackUrl' => route('payment.callback', ['gateway' => self::CODE]),
            'txnAmount' => [
                'value' => number_format($charged, 2, '.', ''),
                'currency' => strtoupper((string) $order->currency),
            ],
            'userInfo' => [
                'custId' => $order->user_id ? 'CUST_'.$order->user_id : 'GUEST_'.$order->number,
            ],
        ];

        $bodyJson = json_encode($body, JSON_UNESCAPED_SLASHES) ?: '{}';
        $signature = PaytmChecksum::generateSignature($bodyJson, $merchantKey);

        $response = Http::acceptJson()
            ->post($this->baseUrl()."/theia/api/v1/initiateTransaction?mid={$mid}&orderId={$order->number}", [
                'head' => [
                    'signature' => $signature,
                ],
                'body' => $body,
            ]);

        $resBody = $response->json('body') ?? [];
        $resultStatus = (string) ($resBody['resultInfo']['resultStatus'] ?? '');
        $txnToken = (string) ($resBody['txnToken'] ?? '');

        if (! $response->successful() || $resultStatus !== 'S' || $txnToken === '') {
            return PaymentResult::failed(
                message: (string) ($resBody['resultInfo']['resultMsg'] ?? __('Failed to initialize Paytm transaction.')),
                orderNumber: $order->number,
                payload: ['http_status' => $response->status(), 'result_code' => $resBody['resultInfo']['resultCode'] ?? null],
            );
        }

        $redirectUrl = $this->baseUrl().'/theia/api/v1/showPaymentPage?'
            .http_build_query([
                'mid' => $mid,
                'orderId' => $order->number,
                'txnToken' => $txnToken,
            ]);

        return PaymentResult::redirect(
            redirectUrl: $redirectUrl,
            gatewayReference: $txnToken,
            orderNumber: $order->number,
            payload: ['txn_token' => $txnToken, 'order_id' => $order->number],
        );
    }

    public function handleCallback(Request $request): PaymentResult
    {
        $creds = $this->credentials();
        $mid = trim((string) ($creds['merchant_id'] ?? ''));
        $merchantKey = trim((string) ($creds['merchant_key'] ?? ''));

        $params = $request->all();
        $checksum = (string) ($params['CHECKSUMHASH'] ?? '');
        $orderNumber = (string) ($params['ORDERID'] ?? $request->query('order', ''));
        $orderNumber = $orderNumber !== '' ? $orderNumber : null;

        if ($checksum === '' || $merchantKey === '' || ! PaytmChecksum::verifySignature($params, $merchantKey, $checksum)) {
            return PaymentResult::failed(
                message: __('Invalid Paytm checksum signature.'),
                gatewayReference: isset($params['TXNID']) ? (string) $params['TXNID'] : null,
                orderNumber: $orderNumber,
            );
        }

        if ($orderNumber === null) {
            return PaymentResult::failed(__('Paytm order ID is missing.'));
        }

        $statusData = $this->fetchTransactionStatus($mid, $merchantKey, $orderNumber);
        if ($statusData === null) {
            return PaymentResult::failed(
                message: __('Unable to verify Paytm transaction status.'),
                gatewayReference: isset($params['TXNID']) ? (string) $params['TXNID'] : null,
                orderNumber: $orderNumber,
            );
        }

        return $this->resultFromPaytmBody($statusData, $orderNumber);
    }

    public function handleWebhook(Request $request): PaymentResult
    {
        $creds = $this->credentials();
        $merchantKey = trim((string) ($creds['merchant_key'] ?? ''));
        if ($merchantKey === '') {
            throw new PaymentSignatureException('Paytm merchant key is not configured.');
        }

        $rawContent = (string) $request->getContent();
        $decoded = json_decode($rawContent, true);

        if (is_array($decoded) && isset($decoded['body']) && is_array($decoded['body'])) {
            $signature = (string) ($decoded['head']['signature'] ?? $request->header('X-Paytm-Signature', ''));
            $bodyJson = json_encode($decoded['body'], JSON_UNESCAPED_SLASHES) ?: '{}';

            if ($signature === '' || ! PaytmChecksum::verifySignature($bodyJson, $merchantKey, $signature)) {
                throw new PaymentSignatureException('Invalid Paytm webhook signature.');
            }

            $body = $decoded['body'];
        } else {
            $params = $request->all();
            $checksum = (string) ($params['CHECKSUMHASH'] ?? '');
            if ($checksum === '' || ! PaytmChecksum::verifySignature($params, $merchantKey, $checksum)) {
                throw new PaymentSignatureException('Invalid Paytm webhook checksum.');
            }

            $body = $params;
        }

        $orderNumber = (string) ($body['orderId'] ?? $body['ORDERID'] ?? '');
        $orderNumber = $orderNumber !== '' ? $orderNumber : null;

        return $this->resultFromPaytmBody($body, $orderNumber);
    }

    public function refund(Payment $payment, float $amount): PaymentResult
    {
        $creds = $this->credentials();
        $mid = trim((string) ($creds['merchant_id'] ?? ''));
        $merchantKey = trim((string) ($creds['merchant_key'] ?? ''));
        $txnId = (string) ($payment->payload['txn_id'] ?? $payment->gateway_reference ?? '');
        $orderNumber = $payment->order?->number;

        if ($mid === '' || $merchantKey === '' || $txnId === '' || $orderNumber === null) {
            return PaymentResult::failed(__('Paytm transaction details missing for refund.'));
        }

        $refId = 'REF-'.$orderNumber.'-'.time();
        $body = [
            'mid' => $mid,
            'txnType' => 'REFUND',
            'orderId' => $orderNumber,
            'txnId' => $txnId,
            'refId' => $refId,
            'refundAmount' => number_format($amount, 2, '.', ''),
        ];

        $bodyJson = json_encode($body, JSON_UNESCAPED_SLASHES) ?: '{}';
        $signature = PaytmChecksum::generateSignature($bodyJson, $merchantKey);

        $res = Http::acceptJson()
            ->post($this->baseUrl().'/refund/apply', [
                'head' => ['signature' => $signature],
                'body' => $body,
            ]);

        $resBody = $res->json('body') ?? [];
        $resultStatus = (string) ($resBody['resultInfo']['resultStatus'] ?? '');

        if (! $res->successful() || ! in_array($resultStatus, ['TXN_SUCCESS', 'PENDING', 'S'], true)) {
            return PaymentResult::failed((string) ($resBody['resultInfo']['resultMsg'] ?? __('Paytm refund failed.')));
        }

        return PaymentResult::completed(
            gatewayReference: (string) ($resBody['refundId'] ?? $refId),
            orderNumber: $orderNumber,
            amountCharged: $amount,
            payload: ['refund_id' => $resBody['refundId'] ?? $refId, 'ref_id' => $refId],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function fetchTransactionStatus(string $mid, string $merchantKey, string $orderNumber): ?array
    {
        $body = [
            'mid' => $mid,
            'orderId' => $orderNumber,
        ];
        $bodyJson = json_encode($body, JSON_UNESCAPED_SLASHES) ?: '{}';
        $signature = PaytmChecksum::generateSignature($bodyJson, $merchantKey);

        $res = Http::acceptJson()
            ->post($this->baseUrl().'/v3/order/status', [
                'head' => ['signature' => $signature],
                'body' => $body,
            ]);

        if (! $res->successful()) {
            return null;
        }

        $bodyData = $res->json('body');

        return is_array($bodyData) ? $bodyData : null;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    protected function resultFromPaytmBody(array $body, ?string $orderNumber): PaymentResult
    {
        $status = (string) ($body['resultInfo']['resultStatus'] ?? $body['STATUS'] ?? '');
        $txnId = (string) ($body['txnId'] ?? $body['TXNID'] ?? '');
        $amount = isset($body['txnAmount']) ? (float) $body['txnAmount'] : (isset($body['TXNAMOUNT']) ? (float) $body['TXNAMOUNT'] : null);

        if ($status === 'TXN_SUCCESS') {
            return PaymentResult::completed(
                gatewayReference: $txnId !== '' ? $txnId : null,
                orderNumber: $orderNumber,
                amountCharged: $amount,
                payload: [
                    'txn_id' => $txnId,
                    'bank_txn_id' => $body['bankTxnId'] ?? $body['BANKTXNID'] ?? null,
                    'paytm_status' => $status,
                ],
            );
        }

        if ($status === 'PENDING') {
            return PaymentResult::pending(
                gatewayReference: $txnId !== '' ? $txnId : null,
                orderNumber: $orderNumber,
                payload: ['paytm_status' => $status],
            );
        }

        return PaymentResult::failed(
            message: (string) ($body['resultInfo']['resultMsg'] ?? $body['RESPMSG'] ?? __('Paytm payment failed.')),
            gatewayReference: $txnId !== '' ? $txnId : null,
            orderNumber: $orderNumber,
            payload: ['paytm_status' => $status],
        );
    }

    protected function baseUrl(): string
    {
        $config = app(PaymentManager::class)->configFor(self::CODE);
        $isSandbox = $config?->is_sandbox ?? true;

        return $isSandbox ? 'https://securegw-stage.paytm.in' : 'https://securegw.paytm.in';
    }

    /**
     * @return array<string, mixed>
     */
    protected function credentials(): array
    {
        return app(PaymentManager::class)->credentialsFor(self::CODE);
    }
}
