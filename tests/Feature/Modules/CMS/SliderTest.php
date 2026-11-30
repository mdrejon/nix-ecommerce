<?php

namespace Tests\Feature\Modules\CMS;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Modules\CMS\Database\Seeders\CmsPageSeeder;
use Modules\CMS\Database\Seeders\SliderSeeder;
use Modules\CMS\Models\Page;
use Modules\CMS\Models\Slider;
use Modules\CMS\Services\HomePageService;
use Modules\MediaManager\Models\Media;
use Tests\TestCase;

class SliderTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            SliderSeeder::class,
            CmsPageSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_slider_seeder_and_scheduled_slide_visibility(): void
    {
        $this->assertDatabaseHas('sliders', ['slug' => 'home-page']);
        $this->assertDatabaseHas('sliders', ['slug' => 'fashion']);
        $this->assertDatabaseHas('sliders', ['slug' => 'fashion-accessories']);
        $this->assertDatabaseHas('sliders', ['slug' => 'grocery']);

        $media = Media::query()->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.cms.sliders.store'), [
            'name' => 'Promo Slider',
            'slug' => 'promo-slider',
            'is_active' => true,
        ])->assertRedirect();

        $slider = Slider::query()->where('slug', 'promo-slider')->firstOrFail();

        // In-window active slide
        $this->actingAs($this->admin)->post(route('admin.cms.sliders.slides.store', $slider), [
            'title' => 'Active Now',
            'image_id' => $media->id,
            'is_active' => true,
            'starts_at' => now()->subDay()->toDateTimeString(),
            'ends_at' => now()->addDay()->toDateTimeString(),
        ])->assertRedirect();

        // Future slide (outside schedule)
        $this->actingAs($this->admin)->post(route('admin.cms.sliders.slides.store', $slider), [
            'title' => 'Future Slide',
            'image_id' => $media->id,
            'is_active' => true,
            'starts_at' => now()->addDays(2)->toDateTimeString(),
        ])->assertRedirect();

        // Expired slide (outside schedule)
        $this->actingAs($this->admin)->post(route('admin.cms.sliders.slides.store', $slider), [
            'title' => 'Expired Slide',
            'image_id' => $media->id,
            'is_active' => true,
            'ends_at' => now()->subDay()->toDateTimeString(),
        ])->assertRedirect();

        $home = Page::query()->where('slug', 'home')->firstOrFail();
        $home->sections()->updateOrCreate(
            ['component' => 'slider'],
            ['settings' => ['slider_id' => $slider->id], 'is_active' => true, 'sort_order' => 0],
        );

        /** @var HomePageService $homeService */
        $homeService = app(HomePageService::class);
        $homeService->forget($home);
        $resolved = $homeService->resolve($home);

        $slides = $resolved[0]['data']['slides'];
        $this->assertCount(1, $slides);
        $this->assertSame('Active Now', $slides[0]['title']);

        $this->actingAs($this->admin)
            ->get(route('admin.cms.sliders.slides.index', $slider))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('CMS::Admin/Sliders/Slides')
                ->has('slides', 3)
            );
    }
}
