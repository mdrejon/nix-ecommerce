<?php

namespace Modules\Blog\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use App\Support\SchemaState;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Blog\Models\BlogCategory;
use Modules\Blog\Models\BlogPost;

class BlogServiceProvider extends BaseModuleServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap([
            'blog_category' => BlogCategory::class,
            'blog_post' => BlogPost::class,
        ]);

        parent::boot();
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'blogs',
            'label' => 'Blogs',
            'icon' => 'fas fa-rss',
            'order' => 115,
        ]);

        $menu->add('admin', [
            'key' => 'blogs.all',
            'parent' => 'blogs',
            'label' => 'All Blogs',
            'route' => 'admin.blogs.index',
            'active' => 'admin.blogs.*',
            'permission' => 'cms.view',
            'order' => 10,
        ]);

        $menu->add('admin', [
            'key' => 'blogs.create',
            'parent' => 'blogs',
            'label' => 'Add Blog',
            'route' => 'admin.blogs.create',
            'active' => 'admin.blogs.create',
            'permission' => 'cms.create',
            'order' => 20,
        ]);

        $menu->add('admin', [
            'key' => 'blogs.categories',
            'parent' => 'blogs',
            'label' => 'Categories',
            'route' => 'admin.blog-categories.index',
            'active' => 'admin.blog-categories.*',
            'permission' => 'cms.view',
            'order' => 30,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function homeSections(): array
    {
        return [
            [
                'key' => 'blog_list',
                'label' => 'Latest Blogs',
                'icon' => 'fas fa-newspaper',
                'vendor_allowed' => false,
                'settings_schema' => [
                    ['name' => 'limit', 'type' => 'number', 'label' => 'Limit', 'default' => 4],
                    ['name' => 'featured_only', 'type' => 'boolean', 'label' => 'Featured Only', 'default' => false],
                ],
                'resolver' => function (array $settings): array {
                    if (! SchemaState::hasTable('blog_posts')) {
                        return ['posts' => []];
                    }

                    $posts = BlogPost::query()
                        ->published()
                        ->with(['category', 'image:id,disk,directory,filename,conversions', 'author:id,name'])
                        ->when((bool) ($settings['featured_only'] ?? false), fn ($q) => $q->where('is_featured', true))
                        ->orderByDesc('published_at')
                        ->limit(max(1, (int) ($settings['limit'] ?? 4)))
                        ->get();

                    return [
                        'posts' => $posts->map(fn (BlogPost $post): array => [
                            'id' => $post->id,
                            'title' => $post->translated('title'),
                            'slug' => $post->slug,
                            'summary' => $post->translated('summary'),
                            'image_url' => $post->image?->url,
                            'category_name' => $post->category?->translated('name'),
                            'author_name' => $post->author?->name,
                            'published_at' => $post->published_at?->toIso8601String(),
                            'url' => route('blog.show', $post->slug),
                        ])->values()->all(),
                    ];
                },
            ],
        ];
    }
}
