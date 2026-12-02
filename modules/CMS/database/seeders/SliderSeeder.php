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
 * Safe to re-run: a slider is (re)filled only when it has no slide whose image file exists,
 * so sliders edited in the admin panel are never touched.
 */
class SliderSeeder extends Seeder
{
    /**
     * @var array<string, array{name: string, slides: list<string>}>
     */
    protected const SLIDERS = [
        'home-page' => ['name' => 'Home Page Slider', 'slides' => ['just-for-you', 'modern-furniture', 'sports-gear', 'wireless-earphones']],
        'fashion' => ['name' => 'Fashion Slider', 'slides' => ['just-for-you', 'sports-gear']],
        'fashion-accessories' => ['name' => 'Fashion Accessories Slider', 'slides' => ['wireless-earphones', 'just-for-you']],
        'grocery' => ['name' => 'Grocery Slider', 'slides' => ['modern-furniture', 'wireless-earphones']],
    ];

    /**
     * Slide content. The "just-for-you" artwork already carries its own headline, so that
     * slide has no text overlay — the whole banner links to the shop instead.
     *
     * @var array<string, array{title: ?string, sub_title: ?string, description: ?string, button_title: ?string, button_link: string}>
     */
    protected const SLIDES = [
        'just-for-you' => [
            'title' => null,
            'sub_title' => null,
            'description' => null,
            'button_title' => null,
            'button_link' => '/search-products?categories=fashion',
        ],
        'modern-furniture' => [
            'title' => 'Modern Furniture',
            'sub_title' => 'Home Living',
            'description' => 'Flash sale — up to 10% off on sofas, chairs and decor.',
            'button_title' => 'Shop Now',
            'button_link' => '/search-products?categories=home-appliances',
        ],
        'sports-gear' => [
            'title' => 'Sports Gear',
            'sub_title' => 'Ride & Play',
            'description' => 'Helmets, riding gear and outdoor essentials — up to 30% off.',
            'button_title' => 'Shop Now',
            'button_link' => '/search-products?categories=sports-outdoor',
        ],
        'wireless-earphones' => [
            'title' => 'Wireless Earphones',
            'sub_title' => 'Gadgets',
            'description' => 'True wireless sound for work, travel and gaming — up to 30% off.',
            'button_title' => 'Shop Now',
            'button_link' => '/search-products?categories=electronic-accessories',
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
                && Storage::disk($slide->image->disk)->exists($slide->image->relativePath()),
        );
    }
}
