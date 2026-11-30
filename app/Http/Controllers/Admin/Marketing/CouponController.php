<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Enums\CouponScope;
use App\Enums\DiscountType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Marketing\CouponRequest;
use App\Http\Resources\Marketing\CouponResource;
use App\Models\Coupon;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('marketing.view'), 403);

        $query = Coupon::query()->with('vendor:id,name');

        $coupons = TableQuery::for($query, $request)
            ->search(['name', 'code'])
            ->filters([
                'discount_type' => 'discount_type',
                'applies_to' => 'applies_to',
                'is_active' => fn ($q, $value) => $q->where('is_active', filter_var($value, FILTER_VALIDATE_BOOLEAN)),
                'vendor_id' => 'vendor_id',
            ])
            ->sortable(['id', 'name', 'code', 'discount_amount', 'used_count', 'starts_at', 'ends_at', 'created_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Admin/Coupons/Index', [
            'coupons' => CouponResource::collection($coupons),
            'filters' => $request->only(['search', 'filter', 'sort', 'direction']),
            'options' => $this->formOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('marketing.create'), 403);

        return Inertia::render('Admin/Coupons/Form', [
            'coupon' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->can('marketing.create'), 403);

        $data = $request->validated();
        $coupon = Coupon::query()->create(Arr::except($data, [
            'product_ids',
            'excluded_product_ids',
            'category_ids',
            'excluded_category_ids',
            'vendor_ids',
        ]));
        $coupon->syncScopeItems($data);

        return redirect()->route('admin.coupons.index')->with('success', __('Coupon created successfully.'));
    }

    public function edit(Request $request, Coupon $coupon): Response
    {
        abort_unless($request->user()?->can('marketing.edit'), 403);

        $coupon->load(['vendor:id,name', 'items']);

        return Inertia::render('Admin/Coupons/Form', [
            'coupon' => (new CouponResource($coupon))->resolve($request),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        abort_unless($request->user()?->can('marketing.edit'), 403);

        $data = $request->validated();
        $coupon->update(Arr::except($data, [
            'product_ids',
            'excluded_product_ids',
            'category_ids',
            'excluded_category_ids',
            'vendor_ids',
        ]));
        $coupon->syncScopeItems($data);

        return redirect()->route('admin.coupons.index')->with('success', __('Coupon updated successfully.'));
    }

    public function destroy(Request $request, Coupon $coupon): RedirectResponse
    {
        abort_unless($request->user()?->can('marketing.delete'), 403);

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
            'scopes' => CouponScope::options(),
        ];
    }
}
