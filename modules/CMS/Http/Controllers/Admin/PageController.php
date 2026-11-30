<?php

namespace Modules\CMS\Http\Controllers\Admin;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Http\Requests\PageRequest;
use Modules\CMS\Http\Resources\PageResource;
use Modules\CMS\Models\Page;
use Modules\CMS\Services\HtmlSanitizerService;

class PageController extends Controller
{
    public function __construct(protected HtmlSanitizerService $sanitizer) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('cms.view'), 403);

        $pages = TableQuery::for(
            Page::query()->whereNull('vendor_id')->where('type', PageType::Page),
            $request,
        )
            ->search(['title', 'slug'])
            ->filters(['is_active'])
            ->sortable(['id', 'title', 'created_at'], 'created_at', 'desc')
            ->paginate();

        return Inertia::render('CMS::Admin/Pages/Index', [
            'items' => PageResource::collection($pages),
            'filters' => $request->only(['search', 'filter']),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('cms.create'), 403);

        return Inertia::render('CMS::Admin/Pages/Form', [
            'item' => null,
        ]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['type'] = PageType::Page;
        $data['content'] = $this->sanitizer->clean($data['content'] ?? null);

        $page = Page::query()->create($data);

        return redirect()->route('admin.cms.pages.edit', $page)->with('success', 'Page created.');
    }

    public function edit(Request $request, Page $page): Response
    {
        abort_unless($request->user()?->can('cms.edit'), 403);
        abort_unless($page->vendor_id === null && $page->type === PageType::Page, 404);

        return Inertia::render('CMS::Admin/Pages/Form', [
            'item' => new PageResource($page),
        ]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        abort_unless($page->vendor_id === null && $page->type === PageType::Page, 404);

        $data = $request->validated();
        $data['content'] = $this->sanitizer->clean($data['content'] ?? null);

        $page->update($data);

        return back()->with('success', 'Page updated.');
    }

    public function destroy(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.delete'), 403);
        abort_unless($page->vendor_id === null && $page->type === PageType::Page, 404);

        $page->delete();

        return redirect()->route('admin.cms.pages.index')->with('success', 'Page deleted.');
    }
}
