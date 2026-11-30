<?php

namespace Modules\CMS\Http\Controllers\Admin;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Http\Requests\PageRequest;
use Modules\CMS\Http\Resources\PageResource;
use Modules\CMS\Models\Page;
use Modules\CMS\Services\HomePageService;

class HomePageController extends Controller
{
    public function __construct(protected HomePageService $homeService) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('cms.view'), 403);

        $homes = Page::query()
            ->whereNull('vendor_id')
            ->where('type', PageType::Home)
            ->orderByDesc('is_default_home')
            ->orderBy('title')
            ->get();

        return Inertia::render('CMS::Admin/HomePages/Index', [
            'items' => PageResource::collection($homes),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('cms.create'), 403);

        return Inertia::render('CMS::Admin/HomePages/Form', [
            'item' => null,
        ]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['type'] = PageType::Home;
        $isDefault = (bool) ($data['is_default_home'] ?? false);

        $page = DB::transaction(function () use ($data, $isDefault): Page {
            if ($isDefault) {
                Page::query()->whereNull('vendor_id')->where('type', PageType::Home)->update(['is_default_home' => false]);
            }

            return Page::query()->create($data);
        });

        return redirect()->route('admin.cms.builder.show', $page->slug)->with('success', 'Home layout created.');
    }

    public function edit(Request $request, Page $page): Response
    {
        abort_unless($request->user()?->can('cms.edit'), 403);
        abort_unless($page->vendor_id === null && $page->type === PageType::Home, 404);

        return Inertia::render('CMS::Admin/HomePages/Form', [
            'item' => new PageResource($page),
        ]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        abort_unless($page->vendor_id === null && $page->type === PageType::Home, 404);

        $data = $request->validated();
        $isDefault = (bool) ($data['is_default_home'] ?? false);

        DB::transaction(function () use ($page, $data, $isDefault): void {
            if ($isDefault) {
                Page::query()
                    ->whereNull('vendor_id')
                    ->where('type', PageType::Home)
                    ->where('id', '!=', $page->id)
                    ->update(['is_default_home' => false]);
            }

            $page->update($data);
        });

        $this->homeService->forget($page);

        return back()->with('success', 'Home page updated.');
    }

    public function setDefault(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.edit'), 403);
        abort_unless($page->vendor_id === null && $page->type === PageType::Home, 404);

        DB::transaction(function () use ($page): void {
            Page::query()->whereNull('vendor_id')->where('type', PageType::Home)->update(['is_default_home' => false]);
            $page->update(['is_default_home' => true, 'is_active' => true]);
        });

        $this->homeService->forget($page);

        return back()->with('success', 'Default home layout updated.');
    }

    public function destroy(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.delete'), 403);
        abort_unless($page->vendor_id === null && $page->type === PageType::Home, 404);

        if ($page->is_default_home) {
            return back()->withErrors(['page' => 'Cannot delete the active default home layout.']);
        }

        $page->delete();
        $this->homeService->forget($page);

        return redirect()->route('admin.cms.homes.index')->with('success', 'Home layout deleted.');
    }
}
