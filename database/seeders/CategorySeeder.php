<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Services\Catalog\CategoryTreeCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds storefront categories from static frontend category pages and filter URLs.
 */
class CategorySeeder extends Seeder
{
    /**
     * @var array<string, list<string>>
     */
    private const TREE = [
        'Fashion' => [
            'Man Fashion',
            'Woman Fashion',
            'Kid Fashion',
            'Clothing & Accessories',
            'Panjabi & Fatua',
            'Jackets & Coats',
            'Shoes',
        ],
        'Electronic Devices' => [
            'Smartphones',
            'Feature Phone',
            'Laptops',
            'Dell Laptops',
            'Cameras',
            'Gaming Consoles',
            'Security Cameras',
        ],
        'Electronic Accessories' => [
            'Mobile Accessories',
            'Computer Accessories',
            'Computer Components',
            'Audio',
            'Camera Accessories',
            'Gaming Accessories',
            'Network Components',
            'Storage',
        ],
        'Home Appliances' => [
            'Food Preparation',
            'Small Kitchen Appliances',
        ],
        'Health & Beauty' => [
            'Bath & Body',
            'Skin Care',
            'Hair Care',
            'Hair Treatments',
            'Fragrances',
            'Personal Care',
            'Beauty Tools',
            'Medical Supplies',
        ],
        'Babies & Toys' => [
            'Baby Gear',
            'Baby Personal Care',
            'Diapering & Potty',
            'Feeding',
            'Nursery',
            'Toys & Games',
            'Stuffed Toys',
        ],
        'Sports & Outdoor' => [
            'Exercise & Fitness',
            'Cycling',
            'Camping & Hiking',
            'Boxing, Martial Arts & MMA',
            'Racket Sports',
            'Team Sports',
        ],
        'Watches & Accessories' => [
            "Men's Watch",
            "Women's Watch",
            'Eyeglasses',
            'Sunglasses',
            "Men's Jewelleries",
            "Women's Jewelleries",
        ],
        'Automotive & Motorbike' => [
            'Auto Oils & Fluids',
            'Car Audio',
            'Exterior Accessories',
            'Interior Accessories',
            'Motorcycle',
            'Motorcycle Riding Gear',
        ],
        'Digital Product' => [
            'WordPress',
            'HTML',
            'Envato',
            'Software',
        ],
    ];

    public function run(): void
    {
        $rootOrder = 1;

        foreach (self::TREE as $parentName => $children) {
            $parentSlug = Str::slug($parentName);
            $parent = Category::query()->updateOrCreate(
                ['slug' => $parentSlug],
                [
                    'name' => $parentName,
                    'parent_id' => null,
                    'sort_order' => $rootOrder++,
                    'is_active' => true,
                    'is_featured' => $rootOrder <= 7,
                    'is_searchable' => true,
                    'show_in_menu' => true,
                ],
            );

            $childOrder = 1;
            foreach ($children as $childName) {
                $childSlug = Str::slug($childName);
                Category::query()->updateOrCreate(
                    ['slug' => $childSlug],
                    [
                        'name' => $childName,
                        'parent_id' => $parent->id,
                        'sort_order' => $childOrder++,
                        'is_active' => true,
                        'is_searchable' => true,
                        'show_in_menu' => true,
                    ],
                );
            }
        }

        app(CategoryTreeCache::class)->forget();
    }
}
