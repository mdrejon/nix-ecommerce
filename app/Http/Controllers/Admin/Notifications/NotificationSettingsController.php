<?php

namespace App\Http\Controllers\Admin\Notifications;

use App\Enums\NotificationAudience;
use App\Http\Controllers\Controller;
use App\Models\NotificationSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationSettingsController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $settings = NotificationSetting::query()
            ->orderBy('event')
            ->orderBy('audience')
            ->get();

        return Inertia::render('Admin/Notifications/Settings', [
            'settings' => $settings,
            'audiences' => NotificationAudience::options(),
            'channels' => ['mail', 'sms', 'database'],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.event' => ['required', 'string', 'max:60'],
            'items.*.audience' => ['required', 'string', 'in:'.implode(',', array_column(NotificationAudience::cases(), 'value'))],
            'items.*.channels' => ['nullable', 'array'],
            'items.*.channels.*' => ['string', 'in:mail,sms,database'],
            'items.*.is_active' => ['required', 'boolean'],
        ]);

        foreach ($validated['items'] as $item) {
            NotificationSetting::query()->updateOrCreate(
                ['event' => $item['event'], 'audience' => $item['audience']],
                [
                    'channels' => array_values(array_unique($item['channels'] ?? [])),
                    'is_active' => (bool) $item['is_active'],
                ],
            );
        }

        return back()->with('success', __('Notification settings saved.'));
    }
}
