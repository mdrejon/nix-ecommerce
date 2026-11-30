<?php

namespace App\Http\Controllers\Admin\Notifications;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Services\Notifications\NotificationEventCatalog;
use App\Services\Notifications\TemplateRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailTemplateController extends Controller
{
    public function __construct(protected TemplateRenderer $renderer) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $templates = EmailTemplate::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->when($request->filled('language_code'), fn ($q) => $q->where('language_code', $request->string('language_code')->toString()))
            ->orderBy('slug')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Notifications/EmailTemplates/Index', [
            'templates' => $templates,
            'filters' => $request->only(['search', 'language_code']),
        ]);
    }

    public function edit(Request $request, EmailTemplate $emailTemplate): Response
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        return Inertia::render('Admin/Notifications/EmailTemplates/Edit', [
            'template' => $emailTemplate,
            'allowed_variables' => NotificationEventCatalog::allowedVariablesFor($emailTemplate->slug),
        ]);
    }

    public function update(Request $request, EmailTemplate $emailTemplate): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $emailTemplate->update($validated);

        return back()->with('success', __('Email template updated.'));
    }

    public function preview(Request $request, EmailTemplate $emailTemplate): JsonResponse
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'variables' => ['nullable', 'array'],
        ]);

        $allowed = NotificationEventCatalog::allowedVariablesFor($emailTemplate->slug);
        $sampleData = array_fill_keys($allowed, 'sample');
        $sampleData['app_name'] = (string) config('app.name', 'NIX eCommerce');

        foreach (($validated['variables'] ?? []) as $key => $val) {
            if (is_string($key) && in_array($key, $allowed, true)) {
                $sampleData[$key] = is_scalar($val) ? (string) $val : '';
            }
        }

        $subject = $this->renderer->render(
            (string) ($validated['subject'] ?? $emailTemplate->subject),
            $sampleData,
            $allowed,
            escapeHtml: false,
        );

        $body = $this->renderer->render(
            (string) ($validated['body'] ?? $emailTemplate->body),
            $sampleData,
            $allowed,
            escapeHtml: true,
        );

        return response()->json([
            'subject' => $subject,
            'body' => $body,
        ]);
    }
}
