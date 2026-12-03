<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\VendorStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DemoStorefrontMediaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Modules\CMS\Database\Seeders\CmsPageSeeder;
use Modules\CMS\Models\PageSection;
use Modules\CMS\Models\Slide;
use Modules\CMS\Models\Slider;
use Modules\MediaManager\Models\Media;
use Tests\TestCase;

class DemoStorefrontMediaSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Bus::fake(); // skip thumbnail generation

        $this->seed([CategorySeeder::class, CmsPageSeeder::class]);
    }

    public function test_every_storefront_image_slot_gets_a_real_demo_image(): void
    {
        $shop = Vendor::query()->create(['name' => 'GameZone BD', 'slug' => 'gamezone-bd', 'status' => VendorStatus::Active]);
        $consoles = Category::query()->where('slug', 'gaming-consoles')->firstOrFail();
        $product = $this->productWithPhoto($consoles);

        $this->seed(DemoStorefrontMediaSeeder::class);

        foreach (Slider::query()->with('slides.image')->get() as $slider) {
            $this->assertNotEmpty($slider->slides, "Slider {$slider->slug} has no slides.");
            $slider->slides->each(fn (Slide $slide) => Storage::disk('public')->assertExists($slide->image->relativePath()));
        }

        $this->assertSame(0, Category::query()->whereNull('icon_id')->count());
        $this->assertSame($product->thumbnail_id, $consoles->fresh()->image_id);

        $shop->refresh();
        Storage::disk('public')->assertExists($shop->logo->relativePath());
        Storage::disk('public')->assertExists($shop->cover->relativePath());

        $banners = PageSection::query()->where('title', 'Featured Banners')->firstOrFail();
        $this->assertCount(2, $banners->settings['items']);
        $this->assertNotNull(Media::query()->find($banners->settings['items'][0]['image_id']));
    }

    public function test_a_slider_whose_image_file_is_missing_is_repaired(): void
    {
        $slider = Slider::query()->create(['name' => 'Home Page Slider', 'slug' => 'home-page', 'is_active' => true]);
        $missing = $this->media('default-slide.webp');
        $slider->slides()->create(['title' => 'Broken', 'image_id' => $missing->id, 'sort_order' => 0, 'is_active' => true]);

        $this->seed(DemoStorefrontMediaSeeder::class);

        $slides = $slider->slides()->with('image')->get();
        $this->assertCount(4, $slides);
        $this->assertNotContains($missing->id, $slides->pluck('image_id')->all());
    }

    public function test_a_slider_still_showing_an_earlier_demo_image_gets_the_current_photos(): void
    {
        $slider = Slider::query()->create(['name' => 'Fashion Slider', 'slug' => 'fashion', 'is_active' => true]);
        $old = $this->media('just-for-you.webp');
        Storage::disk('public')->put($old->relativePath(), 'old demo');
        $slider->slides()->create(['title' => 'Old', 'image_id' => $old->id, 'sort_order' => 0, 'is_active' => true]);

        $this->seed(DemoStorefrontMediaSeeder::class);

        $this->assertSame(
            ['fashion-sale.webp', 'home-living.webp'],
            $slider->slides()->with('image')->orderBy('sort_order')->get()->map(fn (Slide $slide) => $slide->image->original_name)->all(),
        );
    }

    public function test_images_set_in_the_admin_panel_are_kept_and_reruns_add_nothing(): void
    {
        $custom = $this->media('my-slide.webp');
        Storage::disk('public')->put($custom->relativePath(), 'custom');
        $slider = Slider::query()->create(['name' => 'Home Page Slider', 'slug' => 'home-page', 'is_active' => true]);
        $slider->slides()->create(['title' => 'Mine', 'image_id' => $custom->id, 'sort_order' => 0, 'is_active' => true]);
        $fashion = Category::query()->where('slug', 'fashion')->firstOrFail();
        $fashion->update(['icon_id' => $custom->id]);

        $this->seed(DemoStorefrontMediaSeeder::class);
        $mediaCount = Media::query()->count();
        $slideCount = Slide::query()->count();
        $this->seed(DemoStorefrontMediaSeeder::class);

        $this->assertSame([$custom->id], $slider->slides()->pluck('image_id')->all());
        $this->assertSame($custom->id, $fashion->fresh()->icon_id);
        $this->assertSame($mediaCount, Media::query()->count());
        $this->assertSame($slideCount, Slide::query()->count());
    }

    private function media(string $filename): Media
    {
        return Media::query()->create([
            'disk' => 'public',
            'directory' => 'uploads/demo',
            'filename' => $filename,
            'original_name' => $filename,
            'mime_type' => 'image/webp',
            'extension' => 'webp',
            'size' => 100,
        ]);
    }

    private function productWithPhoto(Category $category): Product
    {
        $product = Product::query()->create([
            'code' => 'DEMO00000000001',
            'name' => 'Console',
            'type' => ProductType::Simple,
            'regular_price' => 1000,
            'min_price' => 1000,
            'max_price' => 1000,
            'status' => ProductStatus::Published,
            'thumbnail_id' => $this->media('console.webp')->id,
        ]);
        $product->categories()->attach($category->id);

        return $product;
    }
}
