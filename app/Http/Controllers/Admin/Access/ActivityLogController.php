<?php

namespace App\Http\Controllers\Admin\Access;

use App\Http\Controllers\Controller;
use App\Http\Resources\Access\ActivityLogResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Tables\TableQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('users.view'), 403);

        $query = ActivityLog::query()->with('user:id,name,email');

        if ($request->filled('userId')) {
            $query->where('user_id', $request->integer('userId'));
        }

        $logs = TableQuery::for($query, $request)
            ->search(['action', 'ip', 'user.name', 'user.email'])
            ->filters([
                'action' => 'action',
                'user_id' => 'user_id',
            ])
            ->sortable(['id', 'action', 'created_at'], 'created_at', 'desc')
            ->paginate();

        return Inertia::render('Admin/Users/Activity', [
            'items' => ActivityLogResource::collection($logs),
            'filters' => $request->only(['search', 'userId', 'filter']),
            'selectedUser' => $request->filled('userId')
                ? User::query()->find($request->integer('userId'), ['id', 'name', 'email'])
                : null,
        ]);
    }
}
