<?php

namespace Modules\Blog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Blog\Http\Resources\BlogCategoryResource;
use Modules\Blog\Models\BlogCategory;

class BlogCategoryController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('cms.view'), 403);

        $categories = BlogCategory::query()
            ->withCount('posts')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20);

        return Inertia::render('Blog::Admin/Categories/Index', [
            'categories' => BlogCategoryResource::collection($categories),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:191', Rule::unique('blog_categories', 'slug')],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        BlogCategory::query()->create($validated);

        return back()->with('success', __('Blog category created.'));
    }

    public function update(Request $request, BlogCategory $category): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.edit'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:191', Rule::unique('blog_categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $category->update($validated);

        return back()->with('success', __('Blog category updated.'));
    }

    public function destroy(Request $request, BlogCategory $category): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.delete'), 403);

        $category->delete();

        return back()->with('success', __('Blog category deleted.'));
    }
}
