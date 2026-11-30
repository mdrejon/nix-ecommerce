<?php

namespace Modules\Subscription\Http\Controllers\Admin;

use App\Enums\SubscriptionInterval;
use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Subscription\Http\Resources\SubscriptionPlanResource;
use Modules\Subscription\Http\Resources\VendorSubscriptionResource;
use Modules\Subscription\Models\SubscriptionPlan;
use Modules\Subscription\Models\VendorSubscription;
use Modules\Subscription\Services\SubscriptionService;

class SubscriptionController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SettingsRepository $settings,
    ) {}

    public function index(Request $request): Response
    {
        $plans = SubscriptionPlan::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $vendorSubs = VendorSubscription::query()
            ->with(['vendor:id,name', 'plan'])
            ->orderByDesc('id')
            ->paginate(20);

        return Inertia::render('Modules/Subscription/Admin/Plans', [
            'plans' => SubscriptionPlanResource::collection($plans)->resolve($request),
            'vendor_subscriptions' => VendorSubscriptionResource::collection($vendorSubs)->response($request)->getData(true),
            'settings' => [
                'grace_period_days' => $this->subscriptions->gracePeriodDays(),
                'require_subscription' => $this->subscriptions->isRequiredForAllVendors(),
            ],
        ]);
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $validated = $this->validatePlan($request);
        $this->subscriptions->createPlan($validated);

        return back()->with('success', __('Subscription plan created.'));
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $this->validatePlan($request, $plan->id);
        $this->subscriptions->updatePlan($plan, $validated);

        return back()->with('success', __('Subscription plan updated.'));
    }

    public function destroyPlan(SubscriptionPlan $plan): RedirectResponse
    {
        $this->subscriptions->deletePlan($plan);

        return back()->with('success', __('Subscription plan deleted.'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:90'],
            'require_subscription' => ['sometimes', 'boolean'],
        ]);

        $this->settings->set('subscription.grace_period_days', (int) $validated['grace_period_days']);
        if (array_key_exists('require_subscription', $validated)) {
            $this->settings->set('subscription.require_subscription', (bool) $validated['require_subscription']);
        }

        return back()->with('success', __('Subscription settings saved.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatePlan(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('subscription_plans', 'slug')->ignore($ignoreId),
            ],
            'price' => ['required', 'numeric', 'min:0'],
            'interval' => ['required', Rule::enum(SubscriptionInterval::class)],
            'duration_days' => ['required', 'integer', 'min:0', 'max:36500'],
            'product_limit' => ['nullable', 'integer', 'min:0'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);
    }
}
