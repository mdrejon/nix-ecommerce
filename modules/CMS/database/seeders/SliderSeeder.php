<?php

namespace Modules\CMS\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CMS\Models\Slider;
use Modules\MediaManager\Models\Media;

class SliderSeeder extends Seeder
{
    public function run(): void
    {
        $sliders = [
            'home-page' => 'Home Page Slider',
            'fashion' => 'Fashion Slider',
            'fashion-accessories' => 'Fashion Accessories Slider',
            'grocery' => 'Grocery Slider',
        ];

        $defaultMedia = Media::query()->first() ?? Media::query()->create([
            'disk' => 'public',
            'directory' => 'uploads/demo',
            'filename' => 'default-slide.webp',
            'original_name' => 'default-slide.webp',
            'mime_type' => 'image/webp',
            'extension' => 'webp',
            'size' => 1024,
        ]);

        foreach ($sliders as $slug => $name) {
            $slider = Slider::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'is_active' => true],
            );

            if ($slider->slides()->count() === 0) {
                $slider->slides()->create([
                    'title' => $name,
                    'sub_title' => 'New Collection',
                    'description' => 'Discover trending products at best prices.',
                    'button_title' => 'Shop Now',
                    'button_link' => '/search-products',
                    'image_id' => $defaultMedia->id,
                    'design' => [
                        'title' => ['font_color' => '#000', 'font_size' => '48px', 'animation' => 'fadeInUp', 'delay' => '0.3s', 'direction' => 'left'],
                    ],
                    'sort_order' => 0,
                    'is_active' => true,
                ]);
            }
        }
    }
}
