<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentSignatureException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function __construct(protected PaymentManager $payments) {}

    public function callback(Request $request, string $gateway): RedirectResponse
    {
        if (! $this->payments->has($gateway)) {
            abort(404);
        }

        $outcome = $this->payments->handleCallback($gateway, $request);
        $order = $outcome['order'];
        $result = $outcome['result'];

        if ($order === null) {
            $payment = $outcome['payment'] ?? null;
            $redirectUrl = is_array($payment?->payload) ? ($payment->payload['redirect_after_callback'] ?? null) : null;

            if (is_string($redirectUrl) && $redirectUrl !== '') {
                $flashType = $result->isFailed() ? 'error' : 'success';
                $flashMessage = $result->isFailed()
                    ? ($result->message ?? __('Payment could not be completed.'))
                    : ($result->message ?? __('Payment received successfully.'));

                return redirect()->to($redirectUrl)->with($flashType, $flashMessage);
            }

            return redirect()->route('home')->with('error', $result->message ?? __('Unable to match payment to an order.'));
        }

        if ($request->hasSession()) {
            $request->session()->put('last_order_number', $order->number);
        }

        if ($result->isFailed()) {
            return redirect()->route('checkout.success', $order->number)
                ->with('error', $result->message ?? __('Payment could not be completed.'));
        }

        return redirect()->route('checkout.success', $order->number)
            ->with('success', $result->message ?? __('Payment received successfully.'));
    }

    public function webhook(Request $request, string $gateway): JsonResponse
    {
        if (! $this->payments->has($gateway)) {
            return response()->json(['message' => 'Unknown gateway.'], 404);
        }

        try {
            $outcome = $this->payments->handleWebhook($gateway, $request);
        } catch (PaymentSignatureException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }

        return response()->json([
            'received' => true,
            'order' => $outcome['order']?->number,
            'status' => $outcome['result']->status,
        ]);
    }

    public function retry(Request $request, string $number): Response|RedirectResponse
    {
        $order = Order::query()->where('number', $number)->firstOrFail();

        $user = $request->user();
        $ownsViaUser = $user !== null && $order->user_id !== null && (int) $order->user_id === (int) $user->id;
        $ownsViaSession = $order->user_id === null && $request->hasSession() && $request->session()->get('last_order_number') === $order->number;
        abort_unless($ownsViaUser || $ownsViaSession, 403);

        if ($order->payment_status === PaymentStatus::Paid) {
            return redirect()->route('checkout.success', $order->number);
        }

        $gatewayCode = (string) ($request->query('gateway') ?: $order->payment_method ?: '');
        $result = $this->payments->initiate($order, $gatewayCode);

        if ($result->isRedirect()) {
            return $request->header('X-Inertia')
                ? Inertia::location((string) $result->redirectUrl)
                : redirect()->away((string) $result->redirectUrl);
        }

        return redirect()->route('checkout.success', $order->number);
    }
}
