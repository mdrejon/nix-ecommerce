<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardWidgetRegistry;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

abstract class AbstractDashboardController extends Controller
{
    public function __construct(
        protected DashboardWidgetRegistry $registry,
        protected SettingsRepository $settings,
    ) {}

    abstract protected function panelName(): string;

    abstract protected function pageComponent(): string;

    protected function resolveVendorId(Request $request): ?int
    {
        return null;
    }

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $vendorId = $this->resolveVendorId($request);
        $range = in_array((int) $request->input('range', 30), [7, 30, 365], true)
            ? (int) $request->input('range', 30)
            : 30;

        $widgets = $this->registry->forPanel($this->panelName(), $user, $vendorId, $range);
        $layout = $this->settings->get('dashboard.layout', null, userId: $user->id);

        if (! is_array($layout) || $layout === []) {
            $layout = $this->registry->defaultLayout($widgets);
        }

        return Inertia::render($this->pageComponent(), [
            'widgets' => $widgets,
            'layout' => $layout,
            'range' => $range,
        ]);
    }

    public function updateLayout(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $this->resolveVendorId($request);

        $validated = $request->validate([
            'layout' => ['required', 'array', 'min:1'],
            'layout.*.key' => ['required', 'string', 'max:100'],
            'layout.*.x' => ['required', 'integer', 'min:0', 'max:12'],
            'layout.*.y' => ['required', 'integer', 'min:0'],
            'layout.*.w' => ['required', 'integer', 'min:1', 'max:12'],
            'layout.*.h' => ['required', 'integer', 'min:1', 'max:24'],
            'layout.*.hidden' => ['sometimes', 'boolean'],
        ]);

        $this->settings->set('dashboard.layout', $validated['layout'], userId: $user->id);

        return back()->with('success', __('Dashboard layout saved.'));
    }

    public function forgetCache(): RedirectResponse
    {
        $this->registry->forgetCache();

        return back()->with('success', __('Dashboard widget cache cleared.'));
    }
}
