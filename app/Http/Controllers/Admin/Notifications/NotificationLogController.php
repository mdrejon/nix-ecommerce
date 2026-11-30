<?php

namespace App\Http\Controllers\Admin\Notifications;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\OtpCode;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationLogController extends Controller
{
    public function logs(Request $request): Response
    {
        abort_unless($request->user()?->can('tools.view') || $request->user()?->can('settings.view'), 403);

        $logs = NotificationLog::query()
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->string('channel')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->string('event')->toString()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($q) => $q->where('recipient', 'like', $term)->orWhere('subject', 'like', $term));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Admin/Notifications/Logs', [
            'logs' => $logs,
            'filters' => $request->only(['channel', 'status', 'event', 'search']),
        ]);
    }

    public function otpLogs(Request $request): Response
    {
        abort_unless($request->user()?->can('tools.view') || $request->user()?->can('settings.view'), 403);

        $otps = OtpCode::query()
            ->with('user:id,name,email')
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->string('channel')->toString()))
            ->when($request->filled('search'), fn ($q) => $q->where('destination', 'like', '%'.$request->string('search')->toString().'%'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Admin/Notifications/OtpLogs', [
            'otp_logs' => $otps,
            'filters' => $request->only(['channel', 'search']),
        ]);
    }
}
