<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Resources\Access\ActivityLogResource;
use App\Models\ActivityLog;
use App\Support\Tables\TableQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        $logs = TableQuery::for(
            ActivityLog::query()->with('user:id,name,email')->where('vendor_id', $vendor->id),
            $request,
        )
            ->search(['action', 'ip', 'user.name'])
            ->sortable(['id', 'action', 'created_at'], 'created_at', 'desc')
            ->paginate();

        return Inertia::render('Vendor/Activity/Index', [
            'items' => ActivityLogResource::collection($logs),
            'filters' => $request->only(['search']),
        ]);
    }
}
