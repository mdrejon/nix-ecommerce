<?php

namespace Modules\CMS\Http\Controllers\Vendor;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\Catalog\CategoryTreeCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Http\Requests\PageRequest;
use Modules\CMS\Http\Resources\PageResource;
use Modules\CMS\Models\Page;
use Modules\CMS\Services\HomePageService;
use Modules\CMS\Services\HomeSectionRegistry;

class HomePageController extends Controller
{
    public function __construct(
        protected HomeSectionRegistry $registry,
        protected HomePageService $homeService,
        protected CategoryTreeCache $categoryTree,
    ) {}

    public function index(Request $request): Response
    {
        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        $homes = Page::query()
            ->where('vendor_id', $vendor->id)
            ->where('type', PageType::Home)
            ->orderByDesc('is_default_home')
            ->orderBy('title')
            ->get();

        return Inertia::render('CMS::Vendor/Homes/Index', [
            'items' => PageResource::collection($homes),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('CMS::Vendor/Homes/Form', ['item' => null]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        $data = $request->validated();
        $data['vendor_id'] = $vendor->id;
        $data['type'] = PageType::Home;
        $isDefault = (bool) ($data['is_default_home'] ?? false);

        $page = DB::transaction(function () use ($vendor, $data, $isDefault): Page {
            if ($isDefault) {
                Page::query()->where('vendor_id', $vendor->id)->where('type', PageType::Home)->update(['is_default_home' => false]);
            }

            return Page::query()->create($data);
        });

        return redirect()->route('vendor.homes.builder.show', $page->slug)->with('success', 'Shop home created.');
    }

    public function edit(Request $request, Page $page): Response
    {
        $this->ensureOwner($request, $page);

        return Inertia::render('CMS::Vendor/Homes/Form', [
            'item' => new PageResource($page),
        ]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $this->ensureOwner($request, $page);

        $data = $request->validated();
        $isDefault = (bool) ($data['is_default_home'] ?? false);

        DB::transaction(function () use ($page, $data, $isDefault): void {
            if ($isDefault) {
                Page::query()
                    ->where('vendor_id', $page->vendor_id)
                    ->where('type', PageType::Home)
                    ->where('id', '!=', $page->id)
                    ->update(['is_default_home' => false]);
            }

            $page->update($data);
        });

        $this->homeService->forget($page);

        return back()->with('success', 'Shop home updated.');
    }

    public function builder(Request $request, string $slug): Response
    {
        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        $page = Page::query()
            ->where('vendor_id', $vendor->id)
            ->where('slug', $slug)
            ->with('sections')
            ->firstOrFail();

        return Inertia::render('CMS::Vendor/Homes/Builder', [
            'page' => new PageResource($page),
            'sections' => $page->sections->map(fn ($s): array => [
                'id' => $s->id,
                'component' => $s->component,
                'title' => $s->title,
                'settings' => $s->settings ?? [],
                'sort_order' => (int) $s->sort_order,
                'is_active' => (bool) $s->is_active,
            ])->values(),
            'components' => $this->registry->forVendor(),
            'options' => [
                'categories' => $this->categoryTree->flatOptions(),
                'brands' => Brand::query()->active()->orderBy('name')->get(['id', 'name']),
                'products_search_url' => route('vendor.ajax.products'),
            ],
        ]);
    }

    public function saveBuilder(Request $request, string $slug): RedirectResponse
    {
        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        $page = Page::query()
            ->where('vendor_id', $vendor->id)
            ->where('slug', $slug)
            ->firstOrFail();

        $validated = $request->validate([
            'sections' => ['present', 'array'],
            'sections.*.id' => ['nullable', 'integer'],
            'sections.*.component' => ['required', 'string', 'max:50'],
            'sections.*.title' => ['nullable', 'string', 'max:191'],
            'sections.*.settings' => ['nullable', 'array'],
            'sections.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'sections.*.is_active' => ['boolean'],
        ]);

        $this->homeService->saveSections($page, $validated['sections'], $this->registry, vendorOnly: true);

        return back()->with('success', 'Shop decoration saved.');
    }

    protected function ensureOwner(Request $request, Page $page): void
    {
        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null || (int) $page->vendor_id !== (int) $vendor->id, 403);
    }
}
