<?php

namespace Modules\Delivery\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Finance\WithdrawalResource;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Delivery\Models\DeliveryMan;

class WithdrawalController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('delivery.view')), 403);

        $deliveryUserIds = DeliveryMan::query()->pluck('user_id')->all();

        $withdrawals = Withdrawal::query()
            ->with(['user', 'withdrawalMethod', 'processor'])
            ->where('owner_type', 'user')
            ->whereIn('owner_id', $deliveryUserIds !== [] ? $deliveryUserIds : [0])
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Delivery::Admin/Withdrawals/Index', [
            'items' => WithdrawalResource::collection($withdrawals),
        ]);
    }
}
