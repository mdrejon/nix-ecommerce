<?php

namespace App\Http\Controllers\Admin\Notifications;

use App\Http\Controllers\Controller;
use App\Models\SmsTemplate;
use App\Services\Notifications\NotificationEventCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SmsTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $templates = SmsTemplate::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->orderBy('slug')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Notifications/Sms/Templates', [
            'templates' => $templates,
            'filters' => $request->only(['search']),
        ]);
    }

    public function edit(Request $request, SmsTemplate $smsTemplate): Response
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        return Inertia::render('Admin/Notifications/Sms/TemplateEdit', [
            'template' => $smsTemplate,
            'allowed_variables' => NotificationEventCatalog::allowedVariablesFor($smsTemplate->slug),
        ]);
    }

    public function update(Request $request, SmsTemplate $smsTemplate): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $smsTemplate->update($validated);

        return back()->with('success', __('SMS template updated.'));
    }
}
