<?php

namespace Modules\CMS\Http\Controllers\Admin;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\Catalog\CategoryTreeCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Http\Resources\PageResource;
use Modules\CMS\Models\Page;
use Modules\CMS\Services\HomePageService;
use Modules\CMS\Services\HomeSectionRegistry;

class HomeBuilderController extends Controller
{
    public function __construct(
        protected HomeSectionRegistry $registry,
        protected HomePageService $homeService,
        protected CategoryTreeCache $categoryTree,
    ) {}

    public function show(Request $request, Page $page): Response
    {
        abort_unless($request->user()?->can('cms.edit'), 403);
        abort_unless($page->vendor_id === null && $page->type === PageType::Home, 404);

        $page->load('sections');

        return Inertia::render('CMS::Admin/HomePages/Builder', [
            'page' => new PageResource($page),
            'sections' => $page->sections->map(fn ($s): array => [
                'id' => $s->id,
                'component' => $s->component,
                'title' => $s->title,
                'settings' => $s->settings ?? [],
                'sort_order' => (int) $s->sort_order,
                'is_active' => (bool) $s->is_active,
            ])->values(),
            'components' => $this->registry->all(),
            'options' => [
                'categories' => $this->categoryTree->flatOptions(),
                'brands' => Brand::query()->active()->orderBy('name')->get(['id', 'name']),
                'sliders' => Schema::hasTable('sliders') ? DB::table('sliders')->where('is_active', true)->get(['id', 'name', 'slug']) : [],
                'products_search_url' => route('admin.ajax.products'),
            ],
        ]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.edit'), 403);
        abort_unless($page->vendor_id === null && $page->type === PageType::Home, 404);

        $validated = $request->validate([
            'sections' => ['present', 'array'],
            'sections.*.id' => ['nullable', 'integer'],
            'sections.*.component' => ['required', 'string', 'max:50'],
            'sections.*.title' => ['nullable', 'string', 'max:191'],
            'sections.*.settings' => ['nullable', 'array'],
            'sections.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'sections.*.is_active' => ['boolean'],
        ]);

        $this->homeService->saveSections($page, $validated['sections'], $this->registry, vendorOnly: false);

        return back()->with('success', 'Home page sections saved.');
    }
}
