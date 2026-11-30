<?php

namespace Tests\Feature\Modules\Blog;

use App\Enums\PageType;
use App\Enums\PostStatus;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Blog\Database\Seeders\BlogSeeder;
use Modules\Blog\Models\BlogCategory;
use Modules\Blog\Models\BlogPost;
use Modules\CMS\Models\Page;
use Modules\CMS\Models\PageSection;
use Modules\CMS\Services\HomePageService;
use Modules\CMS\Services\HomeSectionRegistry;
use Tests\TestCase;

class BlogModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');
    }

    public function test_admin_crud_and_seeder_and_storefront_visibility_hide_draft_and_future_posts(): void
    {
        $this->seed([BlogSeeder::class]);
        $this->assertGreaterThanOrEqual(10, BlogPost::query()->count());

        // Customer blocked from admin blog endpoints
        $this->actingAs($this->customer)->get(route('admin.blogs.index'))->assertForbidden();

        // Admin creates category + posts (published, draft, future)
        $this->actingAs($this->admin)->post(route('admin.blog-categories.store'), [
            'name' => 'Tech Tips',
            'is_active' => true,
        ])->assertRedirect();

        $category = BlogCategory::query()->where('slug', 'tech-tips')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.blogs.store'), [
            'blog_category_id' => $category->id,
            'title' => 'Published Post One',
            'summary' => 'Live summary',
            'content' => '<p>Clean content</p><script>alert(1)</script>',
            'status' => PostStatus::Published->value,
            'published_at' => now()->subHour()->toDateTimeString(),
            'is_featured' => true,
        ])->assertRedirect();

        $published = BlogPost::query()->where('slug', 'published-post-one')->firstOrFail();
        $this->assertStringNotContainsString('<script>', $published->content);

        $draft = BlogPost::query()->create([
            'blog_category_id' => $category->id,
            'title' => 'Secret Draft Post',
            'slug' => 'secret-draft-post',
            'content' => '<p>Draft</p>',
            'status' => PostStatus::Draft,
        ]);

        $future = BlogPost::query()->create([
            'blog_category_id' => $category->id,
            'title' => 'Future Scheduled Post',
            'slug' => 'future-scheduled-post',
            'content' => '<p>Future</p>',
            'status' => PostStatus::Published,
            'published_at' => now()->addDays(3),
        ]);

        // Storefront listing shows published, hides draft & future
        $this->get(route('blog.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('posts.data', fn ($items) => collect($items)->contains('slug', $published->slug)
                    && ! collect($items)->contains('slug', $draft->slug)
                    && ! collect($items)->contains('slug', $future->slug)));

        // Category route filters cleanly
        $this->get(route('blog.category', $category->slug))->assertOk();

        // Legacy URL /blogs/page=2 -> 301 redirect to /blogs?page=2
        $this->get('/blogs/page=2')->assertRedirect('/blogs?page=2')->assertStatus(301);

        // Draft and future return 404 on detail route
        $this->get(route('blog.show', $draft->slug))->assertNotFound();
        $this->get(route('blog.show', $future->slug))->assertNotFound();

        // Published post renders and increments views
        $this->get(route('blog.show', $published->slug))->assertOk();
        $this->assertSame(1, $published->fresh()->views);
    }

    public function test_blog_list_home_section_registers_and_drops_when_unregistered(): void
    {
        $registry = app(HomeSectionRegistry::class);
        $this->assertContains('blog_list', $registry->keys());

        $category = BlogCategory::query()->create(['name' => 'Guides', 'is_active' => true]);
        BlogPost::query()->create([
            'blog_category_id' => $category->id,
            'title' => 'Visible Blog Post',
            'slug' => 'visible-blog-post',
            'content' => '<p>Hello</p>',
            'status' => PostStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
        BlogPost::query()->create([
            'blog_category_id' => $category->id,
            'title' => 'Hidden Future Post',
            'slug' => 'hidden-future-post',
            'content' => '<p>Future</p>',
            'status' => PostStatus::Published,
            'published_at' => now()->addHour(),
        ]);

        $home = Page::query()->create([
            'title' => 'Home',
            'slug' => 'home-blog-test',
            'type' => PageType::Home,
            'is_active' => true,
            'is_default_home' => true,
        ]);

        PageSection::query()->create([
            'page_id' => $home->id,
            'component' => 'blog_list',
            'title' => 'From the Blog',
            'settings' => ['limit' => 4],
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $sections = app(HomePageService::class)->resolve($home);
        $this->assertCount(1, $sections);
        $this->assertSame('blog_list', $sections[0]['component']);
        $this->assertCount(1, $sections[0]['data']['posts']);
        $this->assertSame('visible-blog-post', $sections[0]['data']['posts'][0]['slug']);

        // Simulate disabled module by replacing HomeSectionRegistry without Blog's section
        $this->app->instance(HomeSectionRegistry::class, new HomeSectionRegistry);
        Cache::flush();

        $afterDisable = app(HomePageService::class)->resolve($home);
        $this->assertCount(0, $afterDisable);
    }
}
