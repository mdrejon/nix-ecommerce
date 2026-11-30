<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Resources\Marketing\CouponRedemptionResource;
use App\Models\CouponRedemption;
use App\Support\Tables\TableQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CouponRedeemController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('marketing.view'), 403);

        $query = CouponRedemption::query()
            ->with(['coupon:id,code,name,vendor_id', 'user:id,name,email']);

        $redemptions = TableQuery::for($query, $request)
            ->search(['coupon.code', 'user.email', 'user.name'])
            ->filters([
                'coupon_id' => 'coupon_id',
                'user_id' => 'user_id',
                'date_from' => fn ($q, $value) => $q->whereDate('created_at', '>=', (string) $value),
                'date_to' => fn ($q, $value) => $q->whereDate('created_at', '<=', (string) $value),
            ])
            ->sortable(['id', 'discount_amount', 'created_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Admin/Coupons/Redeems', [
            'redemptions' => CouponRedemptionResource::collection($redemptions),
            'filters' => $request->only(['search', 'filter', 'sort', 'direction']),
        ]);
    }
}
