<?php

namespace Modules\CMS\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Http\Requests\ThemeOptionsRequest;

class ThemeOptionsController extends Controller
{
    public function __construct(protected SettingsRepository $settings) {}

    public function edit(Request $request): Response
    {
        abort_unless($request->user()?->can('cms.view'), 403);

        return Inertia::render('CMS::Admin/Theme/Edit', [
            'settings' => $this->settings->group('theme'),
        ]);
    }

    public function update(ThemeOptionsRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $key => $value) {
            $this->settings->set("theme.{$key}", $value);
        }

        return back()->with('success', 'Theme options updated.');
    }
}
