<?php

namespace Modules\Blog\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Blog\Http\Resources\BlogCategoryResource;
use Modules\Blog\Http\Resources\BlogPostResource;
use Modules\Blog\Models\BlogCategory;
use Modules\Blog\Models\BlogPost;

class BlogController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->renderListing($request);
    }

    public function category(Request $request, string $slug): Response
    {
        $category = BlogCategory::query()
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->renderListing($request, $category);
    }

    public function redirectLegacyPage(int $page): RedirectResponse
    {
        return redirect()->route('blog.index', ['page' => max(1, $page)], 301);
    }

    public function show(Request $request, string $slug): Response
    {
        $post = BlogPost::query()
            ->published()
            ->where('slug', $slug)
            ->with(['category', 'image:id,disk,directory,filename,conversions', 'author:id,name'])
            ->firstOrFail();

        $post->increment('views');
        $post->refresh();

        $related = BlogPost::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->when($post->blog_category_id !== null, fn ($q) => $q->where('blog_category_id', $post->blog_category_id))
            ->with(['category', 'image:id,disk,directory,filename,conversions'])
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        $prev = BlogPost::query()
            ->published()
            ->where('published_at', '<', $post->published_at)
            ->orderByDesc('published_at')
            ->first(['id', 'title', 'slug']);

        $next = BlogPost::query()
            ->published()
            ->where('published_at', '>', $post->published_at)
            ->orderBy('published_at')
            ->first(['id', 'title', 'slug']);

        $categories = BlogCategory::query()
            ->active()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->get();

        return Inertia::render('Blog::Storefront/Show', [
            'post' => BlogPostResource::make($post)->resolve($request),
            'related_posts' => BlogPostResource::collection($related)->resolve($request),
            'prev_post' => $prev ? ['title' => $prev->translated('title'), 'slug' => $prev->slug, 'url' => route('blog.show', $prev->slug)] : null,
            'next_post' => $next ? ['title' => $next->translated('title'), 'slug' => $next->slug, 'url' => route('blog.show', $next->slug)] : null,
            'categories' => BlogCategoryResource::collection($categories)->resolve($request),
            'seo' => [
                'title' => $post->meta_title ?: $post->translated('title'),
                'description' => $post->meta_description ?: (string) $post->translated('summary'),
                'og_image' => $post->image?->url,
            ],
        ]);
    }

    protected function renderListing(Request $request, ?BlogCategory $activeCategory = null): Response
    {
        $year = $request->integer('year');
        $search = trim((string) $request->query('search', ''));

        $posts = BlogPost::query()
            ->published()
            ->with(['category', 'image:id,disk,directory,filename,conversions', 'author:id,name'])
            ->when($activeCategory !== null, fn ($q) => $q->where('blog_category_id', $activeCategory->id))
            ->when($year > 0, fn ($q) => $q->whereYear('published_at', $year))
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.$search.'%';
                $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('summary', 'like', $term));
            })
            ->orderByDesc('published_at')
            ->paginate(12)
            ->withQueryString();

        $categories = BlogCategory::query()
            ->active()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->get();

        $recent = BlogPost::query()
            ->published()
            ->with(['image:id,disk,directory,filename,conversions'])
            ->orderByDesc('published_at')
            ->limit(5)
            ->get();

        return Inertia::render('Blog::Storefront/Index', [
            'posts' => BlogPostResource::collection($posts),
            'categories' => BlogCategoryResource::collection($categories)->resolve($request),
            'active_category' => $activeCategory ? BlogCategoryResource::make($activeCategory)->resolve($request) : null,
            'recent_posts' => BlogPostResource::collection($recent)->resolve($request),
            'filters' => $request->only(['year', 'search']),
        ]);
    }
}
