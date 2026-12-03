<?php

namespace Modules\CMS\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Modules\CMS\Models\Slide;
use Modules\CMS\Models\Slider;
use Modules\MediaManager\Services\DemoMediaImporter;

/**
 * Demo hero sliders with real banner photos (database/seeders/demo/uploads/storefront/slides).
 *
 * Safe to re-run: a slider is (re)filled only when none of its slides shows a working image
 * other than an earlier demo image, so sliders edited in the admin panel are never touched.
 */
class SliderSeeder extends Seeder
{
    /**
     * @var array<string, array{name: string, slides: list<string>}>
     */
    protected const SLIDERS = [
        'home-page' => ['name' => 'Home Page Slider', 'slides' => ['fashion-sale', 'gaming-gear', 'wireless-headphones', 'home-living']],
        'fashion' => ['name' => 'Fashion Slider', 'slides' => ['fashion-sale', 'home-living']],
        'fashion-accessories' => ['name' => 'Fashion Accessories Slider', 'slides' => ['wireless-headphones', 'fashion-sale']],
        'grocery' => ['name' => 'Grocery Slider', 'slides' => ['home-living', 'gaming-gear']],
    ];

    /**
     * Images of earlier demo sets. A slider that only shows these (or broken images) is
     * refreshed with the current set; anything uploaded in the admin panel is kept.
     *
     * @var list<string>
     */
    protected const PREVIOUS_DEMO_IMAGES = [
        'default-slide.webp',
        'just-for-you.webp',
        'modern-furniture.webp',
        'sports-gear.webp',
        'wireless-earphones.webp',
    ];

    /**
     * Slide content. Photos: Pexels (free for commercial use) — see slides/SOURCES.txt.
     *
     * @var array<string, array{title: ?string, sub_title: ?string, description: ?string, button_title: ?string, button_link: string}>
     */
    protected const SLIDES = [
        'fashion-sale' => [
            'title' => 'Mega Fashion Sale',
            'sub_title' => 'New Season',
            'description' => 'Fresh styles for men and women — up to 30% off this week.',
            'button_title' => 'Shop Fashion',
            'button_link' => '/search-products?categories=fashion',
        ],
        'gaming-gear' => [
            'title' => 'Level Up Your Game',
            'sub_title' => 'Gaming Zone',
            'description' => 'Consoles, controllers and accessories with official warranty.',
            'button_title' => 'Shop Gaming',
            'button_link' => '/search-products?categories=gaming-accessories',
        ],
        'wireless-headphones' => [
            'title' => 'Wireless Headphones',
            'sub_title' => 'Gadgets',
            'description' => 'Crystal-clear sound for work, travel and play — up to 25% off.',
            'button_title' => 'Shop Audio',
            'button_link' => '/search-products?categories=audio',
        ],
        'home-living' => [
            'title' => 'Cozy Home Living',
            'sub_title' => 'Home & Furniture',
            'description' => 'Sofas, decor and kitchen essentials for every corner of your home.',
            'button_title' => 'Shop Home',
            'button_link' => '/search-products?categories=home-appliances',
        ],
    ];

    public function run(): void
    {
        $importer = app(DemoMediaImporter::class);

        foreach (self::SLIDERS as $slug => $config) {
            $slider = Slider::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $config['name'], 'is_active' => true],
            );

            if ($this->hasWorkingSlide($slider)) {
                continue;
            }

            $slider->slides()->delete();

            foreach ($config['slides'] as $index => $key) {
                $image = $importer->import("storefront/slides/{$key}.webp");

                if ($image === null) {
                    continue;
                }

                $slider->slides()->create([
                    ...self::SLIDES[$key],
                    'image_id' => $image->id,
                    'design' => [],
                    'sort_order' => $index,
                    'is_active' => true,
                ]);
            }
        }
    }

    protected function hasWorkingSlide(Slider $slider): bool
    {
        return $slider->slides()->with('image')->get()->contains(
            fn (Slide $slide): bool => $slide->image !== null
                && ! in_array($slide->image->original_name, self::PREVIOUS_DEMO_IMAGES, true)
                && Storage::disk($slide->image->disk)->exists($slide->image->relativePath()),
        );
    }
}
