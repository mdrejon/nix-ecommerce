<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\TranslationUpdateRequest;
use App\Http\Resources\Settings\LanguageResource;
use App\Models\Language;
use App\Models\Translation;
use App\Services\Localization\TranslationLoader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TranslationController extends Controller
{
    public function __construct(protected TranslationLoader $loader) {}

    public function index(Request $request, Language $language): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $search = trim((string) $request->string('search'));
        $merged = $this->loader->forLocale($language->code);

        $items = collect($merged)
            ->map(fn (string $value, string $key): array => [
                'key' => $key,
                'value' => $value,
                'group' => '*',
            ])
            ->when($search !== '', function ($collection) use ($search) {
                $needle = Str::lower($search);

                return $collection->filter(
                    fn (array $row): bool => str_contains(Str::lower($row['key']), $needle)
                        || str_contains(Str::lower($row['value']), $needle)
                );
            })
            ->values();

        $perPage = 50;
        $page = max(1, (int) $request->integer('page', 1));
        $paginator = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return Inertia::render('Admin/Settings/Translations', [
            'language' => new LanguageResource($language),
            'translations' => $paginator,
            'filters' => ['search' => $search],
        ]);
    }

    public function update(TranslationUpdateRequest $request, Language $language): RedirectResponse
    {
        foreach ($request->validated('translations') as $item) {
            Translation::query()->updateOrCreate(
                [
                    'language_code' => $language->code,
                    'group' => $item['group'] ?? '*',
                    'key' => $item['key'],
                ],
                [
                    'value' => $item['value'],
                ],
            );
        }

        $this->loader->forget($language->code);

        return back()->with('success', 'Translations updated.');
    }
}
