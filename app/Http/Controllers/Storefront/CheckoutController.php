<?php

namespace App\Http\Controllers\Storefront;

use App\Contracts\ShippingCalculator;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\PlaceOrderRequest;
use App\Http\Resources\Orders\OrderResource;
use App\Models\Address;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Services\Payments\PaymentManager;
use App\Services\Sales\CheckoutService;
use App\Services\Storefront\CartService;
use App\Support\SchemaState;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected CheckoutService $checkoutService,
        protected ShippingCalculator $shippingCalculator,
        protected SettingsRepository $settings,
        protected PaymentManager $paymentManager,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        if (! (bool) $this->settings->get('order.guest_checkout', true) && $request->user() === null) {
            return redirect()->route('login');
        }

        $cart = $this->cartService->current($request);
        $summary = $this->cartService->summary($cart, $request);

        if ($summary['count'] === 0) {
            return redirect()->route('cart.index')->with('error', __('Your shopping cart is empty.'));
        }

        $user = $request->user();
        $addresses = $user !== null && SchemaState::hasTable('addresses')
            ? Address::query()->where('user_id', $user->id)->orderByDesc('is_default_shipping')->get()
            : collect();

        $defaultAddress = $addresses->firstWhere('is_default_shipping', true) ?? $addresses->first();
        $shippingQuotes = [];

        if ($defaultAddress !== null) {
            $addressArr = [
                'country_id' => $defaultAddress->country_id,
                'state_id' => $defaultAddress->state_id,
                'city_id' => $defaultAddress->city_id,
                'zip' => $defaultAddress->zip,
            ];
            $freeVendors = (array) ($summary['free_shipping_vendor_ids'] ?? []);
            foreach ($summary['groups'] as $group) {
                $shippingQuotes[] = [
                    'vendor_id' => $group['vendor_id'],
                    'methods' => $this->shippingCalculator->methodsFor($group, $addressArr, [
                        'free_shipping_vendor_ids' => $freeVendors,
                    ])->values()->all(),
                ];
            }
        }

        $paymentMethods = $this->paymentManager->availableForCart($summary, $user);

        return Inertia::render('Storefront/Checkout', [
            'cart' => $summary,
            'addresses' => $addresses,
            'address_settings' => $this->settings->group('address'),
            'countries' => SchemaState::hasTable('countries')
                ? Country::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'iso2'])
                : [],
            'shipping_quotes' => $shippingQuotes,
            'payment_methods' => $paymentMethods,
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    public function store(PlaceOrderRequest $request): HttpResponse|RedirectResponse
    {
        if (! (bool) $this->settings->get('order.guest_checkout', true) && $request->user() === null) {
            return redirect()->route('login');
        }

        $payload = $request->validated();
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));

        if ($idempotencyKey !== '') {
            $existingOrder = Order::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existingOrder !== null) {
                if ($request->hasSession()) {
                    $request->session()->put('last_order_number', $existingOrder->number);
                }

                return redirect()->route('checkout.success', $existingOrder->number);
            }
        }

        $cart = $this->cartService->current($request);
        if ($cart === null || $cart->items()->count() === 0) {
            return redirect()->route('cart.index')->with('error', __('Your shopping cart is empty.'));
        }

        $payload['ip'] = $request->ip();
        $payload['user_agent'] = $request->userAgent();

        $order = $this->checkoutService->place($payload, $cart, $request->user());

        if ($request->hasSession()) {
            $request->session()->put('last_order_number', $order->number);
        }

        $gatewayCode = trim((string) ($order->payment_method ?? ''));
        if (
            $gatewayCode !== ''
            && $this->paymentManager->has($gatewayCode)
            && SchemaState::hasTable('payment_gateways')
            && PaymentGateway::query()->exists()
        ) {
            $result = $this->paymentManager->initiate($order, $gatewayCode);

            if ($result->isRedirect()) {
                return $request->header('X-Inertia')
                    ? Inertia::location((string) $result->redirectUrl)
                    : redirect()->away((string) $result->redirectUrl);
            }
        }

        return redirect()->route('checkout.success', $order->number);
    }

    public function success(Request $request, string $number): Response
    {
        $order = Order::query()
            ->where('number', $number)
            ->with(['subOrders.vendor:id,name,slug', 'subOrders.items', 'addresses', 'status'])
            ->firstOrFail();

        $user = $request->user();
        $ownsViaUser = $user !== null && $order->user_id !== null && (int) $order->user_id === (int) $user->id;
        $ownsViaSession = $order->user_id === null && $request->hasSession() && $request->session()->get('last_order_number') === $order->number;

        abort_unless($ownsViaUser || $ownsViaSession, 403);

        return Inertia::render('Storefront/Checkout/Success', [
            'order' => (new OrderResource($order))->resolve($request),
        ]);
    }
}
