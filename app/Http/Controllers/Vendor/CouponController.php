<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\CouponScope;
use App\Enums\DiscountType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\VendorCouponRequest;
use App\Http\Resources\Marketing\CouponResource;
use App\Models\Coupon;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Coupon::class);

        $vendor = $request->user()?->currentVendor();
        abort_unless($vendor !== null, 403);

        $query = Coupon::query()->where('vendor_id', $vendor->id);

        $coupons = TableQuery::for($query, $request)
            ->search(['name', 'code'])
            ->sortable(['id', 'name', 'code', 'discount_amount', 'used_count', 'created_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Vendor/Coupons/Index', [
            'coupons' => CouponResource::collection($coupons),
            'filters' => $request->only(['search', 'filter', 'sort', 'direction']),
            'options' => $this->formOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Coupon::class);

        return Inertia::render('Vendor/Coupons/Form', [
            'coupon' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(VendorCouponRequest $request): RedirectResponse
    {
        Gate::authorize('create', Coupon::class);

        $vendor = $request->user()?->currentVendor();
        abort_unless($vendor !== null, 403);

        $data = $request->validated();
        $data['vendor_id'] = $vendor->id;

        $coupon = Coupon::query()->create(Arr::except($data, ['product_ids', 'excluded_product_ids']));
        $coupon->syncScopeItems($data);

        return redirect()->route('vendor.coupons.index')->with('success', __('Coupon created successfully.'));
    }

    public function edit(Request $request, Coupon $coupon): Response
    {
        Gate::authorize('update', $coupon);

        $coupon->load('items');

        return Inertia::render('Vendor/Coupons/Form', [
            'coupon' => (new CouponResource($coupon))->resolve($request),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(VendorCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        Gate::authorize('update', $coupon);

        $data = $request->validated();
        $coupon->update(Arr::except($data, ['product_ids', 'excluded_product_ids']));
        $coupon->syncScopeItems($data);

        return redirect()->route('vendor.coupons.index')->with('success', __('Coupon updated successfully.'));
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        Gate::authorize('delete', $coupon);

        $coupon->delete();

        return back()->with('success', __('Coupon deleted successfully.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'discount_types' => DiscountType::options(),
            'scopes' => collect(CouponScope::options())
                ->whereIn('value', [CouponScope::All->value, CouponScope::Products->value])
                ->values()
                ->all(),
        ];
    }
}
