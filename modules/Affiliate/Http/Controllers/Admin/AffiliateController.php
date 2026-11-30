<?php

namespace Modules\Affiliate\Http\Controllers\Admin;

use App\Enums\AffiliateReferralStatus;
use App\Enums\AffiliateStatus;
use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Affiliate\Http\Resources\AffiliateReferralResource;
use Modules\Affiliate\Http\Resources\AffiliateResource;
use Modules\Affiliate\Models\Affiliate;
use Modules\Affiliate\Models\AffiliateReferral;
use Modules\Affiliate\Services\AffiliateService;

class AffiliateController extends Controller
{
    public function __construct(
        protected AffiliateService $affiliates,
        protected SettingsRepository $settings,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorizeAdmin($request, 'affiliate.view');

        $query = Affiliate::query()
            ->with('user')
            ->withCount(['clicks', 'referrals']);

        $paginator = TableQuery::for($query, $request)
            ->search(['code', 'user.name', 'user.email'])
            ->sortable(['id', 'code', 'status', 'created_at'], 'id', 'desc')
            ->filters(['status'])
            ->paginate();

        return Inertia::render('Affiliate::Admin/Affiliates/Index', [
            'items' => AffiliateResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [
                'statuses' => AffiliateStatus::options(),
            ],
        ]);
    }

    public function approve(Request $request, Affiliate $affiliate): RedirectResponse
    {
        $this->authorizeAdmin($request, 'affiliate.manage');
        $affiliate->forceFill(['status' => AffiliateStatus::Active])->save();

        return back()->with('success', __('Affiliate approved.'));
    }

    public function suspend(Request $request, Affiliate $affiliate): RedirectResponse
    {
        $this->authorizeAdmin($request, 'affiliate.manage');
        $affiliate->forceFill(['status' => AffiliateStatus::Suspended])->save();

        return back()->with('success', __('Affiliate suspended.'));
    }

    public function updateRate(Request $request, Affiliate $affiliate): RedirectResponse
    {
        $this->authorizeAdmin($request, 'affiliate.manage');

        $validated = $request->validate([
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $affiliate->forceFill([
            'commission_rate' => $validated['commission_rate'] !== null ? (float) $validated['commission_rate'] : null,
        ])->save();

        return back()->with('success', __('Affiliate commission rate updated.'));
    }

    public function referrals(Request $request): Response
    {
        $this->authorizeAdmin($request, 'affiliate.view');

        $query = AffiliateReferral::query()->with(['affiliate.user', 'order']);

        $paginator = TableQuery::for($query, $request)
            ->search(['affiliate.code', 'order.number'])
            ->sortable(['id', 'order_amount', 'commission', 'status', 'created_at'], 'id', 'desc')
            ->filters(['status', 'affiliate_id'])
            ->paginate();

        return Inertia::render('Affiliate::Admin/Referrals/Index', [
            'items' => AffiliateReferralResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [
                'statuses' => AffiliateReferralStatus::options(),
            ],
        ]);
    }

    public function approveReferral(Request $request, AffiliateReferral $referral): RedirectResponse
    {
        $this->authorizeAdmin($request, 'affiliate.manage');
        $this->affiliates->approveAndPay($referral, $request->user());

        return back()->with('success', __('Referral approved and commission credited.'));
    }

    public function rejectReferral(Request $request, AffiliateReferral $referral): RedirectResponse
    {
        $this->authorizeAdmin($request, 'affiliate.manage');
        $this->affiliates->rejectReferral($referral);

        return back()->with('success', __('Referral rejected.'));
    }

    public function settings(Request $request): Response
    {
        $this->authorizeAdmin($request, 'affiliate.manage');

        return Inertia::render('Affiliate::Admin/Settings', [
            'settings' => [
                'default_commission_rate' => (float) $this->settings->get('affiliate.default_commission_rate', 5),
                'cookie_days' => (int) $this->settings->get('affiliate.cookie_days', 30),
                'auto_approve_signup' => (bool) $this->settings->get('affiliate.auto_approve_signup', false),
                'auto_pay_on_complete' => (bool) $this->settings->get('affiliate.auto_pay_on_complete', true),
            ],
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request, 'affiliate.manage');

        $validated = $request->validate([
            'default_commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'cookie_days' => ['required', 'integer', 'min:1', 'max:365'],
            'auto_approve_signup' => ['required', 'boolean'],
            'auto_pay_on_complete' => ['required', 'boolean'],
        ]);

        $this->settings->set('affiliate.default_commission_rate', (float) $validated['default_commission_rate']);
        $this->settings->set('affiliate.cookie_days', (int) $validated['cookie_days']);
        $this->settings->set('affiliate.auto_approve_signup', (bool) $validated['auto_approve_signup']);
        $this->settings->set('affiliate.auto_pay_on_complete', (bool) $validated['auto_pay_on_complete']);

        return back()->with('success', __('Affiliate settings updated.'));
    }

    protected function authorizeAdmin(Request $request, string $permission): void
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can($permission)), 403);
    }
}
