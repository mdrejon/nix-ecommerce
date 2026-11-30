<?php

namespace Modules\Subscription\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Subscription\Http\Resources\SubscriptionPlanResource;
use Modules\Subscription\Http\Resources\VendorSubscriptionResource;
use Modules\Subscription\Models\SubscriptionPlan;
use Modules\Subscription\Services\SubscriptionService;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class MyPlanController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptions,
        protected PaymentManager $payments,
    ) {}

    public function index(Request $request): Response
    {
        $vendorRef = $request->user()?->currentVendor();
        abort_if($vendorRef === null, 403);
        $vendor = Vendor::query()->findOrFail((int) $vendorRef->id);

        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $current = $this->subscriptions->latestForVendor($vendor);
        $active = $this->subscriptions->activeForVendor($vendor);
        $productCount = Product::query()->where('vendor_id', $vendor->id)->count();

        $gateways = $plans->isNotEmpty()
            ? $this->payments->availableForAmount((float) $plans->max('price'), $request->user())
            : [];

        return Inertia::render('Modules/Subscription/Vendor/MyPlan', [
            'plans' => SubscriptionPlanResource::collection($plans)->resolve($request),
            'current_subscription' => $current !== null
                ? (new VendorSubscriptionResource($current))->resolve($request)
                : null,
            'is_accessible' => $active !== null,
            'grace_period_days' => $this->subscriptions->gracePeriodDays(),
            'product_count' => $productCount,
            'gateways' => $gateways,
        ]);
    }

    public function subscribe(Request $request): SymfonyResponse|RedirectResponse
    {
        $vendorRef = $request->user()?->currentVendor();
        $user = $request->user();
        abort_if($vendorRef === null || $user === null, 403);
        $vendor = Vendor::query()->findOrFail((int) $vendorRef->id);

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'payment_method' => ['nullable', 'string', 'max:50'],
        ]);

        $plan = SubscriptionPlan::query()->findOrFail((int) $validated['plan_id']);

        $outcome = $this->subscriptions->subscribe(
            vendor: $vendor,
            user: $user,
            plan: $plan,
            gatewayCode: $validated['payment_method'] ?? null,
        );

        $result = $outcome['result'];

        if ($result !== null && $result->isRedirect()) {
            return $request->header('X-Inertia')
                ? Inertia::location((string) $result->redirectUrl)
                : redirect()->away((string) $result->redirectUrl);
        }

        if ($result !== null && $result->isFailed()) {
            return back()->with('error', $result->message ?? __('Subscription payment failed.'));
        }

        $message = $result !== null && ! $result->isCompleted()
            ? __('Subscription request created. It will activate once payment is confirmed.')
            : __('Subscription plan activated.');

        return redirect()->route('vendor.subscription.index')->with('success', $message);
    }
}
