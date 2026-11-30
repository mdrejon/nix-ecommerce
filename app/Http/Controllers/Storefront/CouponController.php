<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Marketing\CouponResource;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $coupons = Coupon::query()
            ->scheduledActive()
            ->where('is_public', true)
            ->where(function ($q): void {
                $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->with('vendor:id,name,slug')
            ->latest('id')
            ->paginate(24);

        return Inertia::render('Storefront/Coupons', [
            'coupons' => CouponResource::collection($coupons),
        ]);
    }
}
