<?php

namespace Modules\Blog\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Blog\Http\Resources\BlogCategoryResource;
use Modules\Blog\Http\Resources\BlogPostResource;
use Modules\Blog\Models\BlogCategory;
use Modules\Blog\Models\BlogPost;
use Modules\CMS\Services\HtmlSanitizerService;

class BlogPostController extends Controller
{
    public function __construct(protected HtmlSanitizerService $sanitizer) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('cms.view'), 403);

        $posts = BlogPost::query()
            ->with(['category', 'image:id,disk,directory,filename,conversions', 'author:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('category_id'), fn ($q) => $q->where('blog_category_id', (int) $request->input('category_id')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Blog::Admin/Posts/Index', [
            'posts' => BlogPostResource::collection($posts),
            'categories' => BlogCategoryResource::collection(BlogCategory::query()->active()->get())->resolve($request),
            'statuses' => PostStatus::options(),
            'filters' => $request->only(['status', 'category_id', 'search']),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('cms.create'), 403);

        return Inertia::render('Blog::Admin/Posts/Form', [
            'post' => null,
            'categories' => BlogCategoryResource::collection(BlogCategory::query()->active()->get())->resolve($request),
            'statuses' => PostStatus::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->can('cms.create'), 403);

        $validated = $this->validatePost($request);
        $validated['author_id'] = $user->id;
        $validated['content'] = $this->sanitizer->clean($validated['content']);

        if ($validated['status'] === PostStatus::Published->value && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        $post = BlogPost::query()->create($validated);

        return redirect()->route('admin.blogs.edit', $post)
            ->with('success', __('Blog post created successfully.'));
    }

    public function edit(Request $request, BlogPost $post): Response
    {
        abort_unless($request->user()?->can('cms.edit'), 403);

        $post->load(['category', 'image:id,disk,directory,filename,conversions', 'author:id,name']);

        return Inertia::render('Blog::Admin/Posts/Form', [
            'post' => BlogPostResource::make($post)->resolve($request),
            'categories' => BlogCategoryResource::collection(BlogCategory::query()->active()->get())->resolve($request),
            'statuses' => PostStatus::options(),
        ]);
    }

    public function update(Request $request, BlogPost $post): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.edit'), 403);

        $validated = $this->validatePost($request, $post);
        $validated['content'] = $this->sanitizer->clean($validated['content']);

        if ($validated['status'] === PostStatus::Published->value && empty($validated['published_at']) && $post->published_at === null) {
            $validated['published_at'] = now();
        }

        $post->update($validated);

        return back()->with('success', __('Blog post updated successfully.'));
    }

    public function destroy(Request $request, BlogPost $post): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.delete'), 403);

        $post->delete();

        return redirect()->route('admin.blogs.index')
            ->with('success', __('Blog post deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatePost(Request $request, ?BlogPost $post = null): array
    {
        return $request->validate([
            'blog_category_id' => ['nullable', 'integer', 'exists:blog_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('blog_posts', 'slug')->ignore($post?->id),
            ],
            'summary' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string'],
            'image_id' => ['nullable', 'integer', 'exists:media,id'],
            'status' => ['required', Rule::enum(PostStatus::class)],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:191'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
