<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Enums\TextDirection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\LanguageRequest;
use App\Http\Resources\Settings\LanguageResource;
use App\Models\Language;
use App\Support\Settings\SharedSettingsBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LanguageController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $languages = Language::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Settings/Languages', [
            'languages' => LanguageResource::collection($languages),
            'directions' => TextDirection::options(),
        ]);
    }

    public function store(LanguageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isDefault = (bool) ($data['is_default'] ?? false);

        DB::transaction(function () use ($data, $isDefault): void {
            if ($isDefault) {
                Language::query()->update(['is_default' => false]);
                $data['is_active'] = true;
            }

            Language::query()->create($data);
        });

        SharedSettingsBuilder::forgetCurrencyAndLanguageCaches();

        return back()->with('success', 'Language created.');
    }

    public function update(LanguageRequest $request, Language $language): RedirectResponse
    {
        $data = $request->validated();
        $isDefault = (bool) ($data['is_default'] ?? false);

        if ($language->is_default && ! $isDefault) {
            return back()->withErrors([
                'is_default' => 'Please mark another language as default instead.',
            ]);
        }

        DB::transaction(function () use ($language, $data, $isDefault): void {
            if ($isDefault) {
                Language::query()->where('id', '!=', $language->id)->update(['is_default' => false]);
                $data['is_active'] = true;
            }

            $language->update($data);
        });

        SharedSettingsBuilder::forgetCurrencyAndLanguageCaches();

        return back()->with('success', 'Language updated.');
    }

    public function destroy(Request $request, Language $language): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        if ($language->is_default) {
            return back()->withErrors([
                'language' => 'The default language cannot be deleted.',
            ]);
        }

        $language->delete();
        SharedSettingsBuilder::forgetCurrencyAndLanguageCaches();

        return back()->with('success', 'Language deleted.');
    }
}
