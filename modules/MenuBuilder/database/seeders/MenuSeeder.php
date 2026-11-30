<?php

namespace Modules\MenuBuilder\Database\Seeders;

use App\Enums\MenuItemType;
use Illuminate\Database\Seeder;
use Modules\MenuBuilder\Models\Menu;
use Modules\MenuBuilder\Models\MenuItem;
use Modules\MenuBuilder\Services\MenuCache;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            'header' => [
                'name' => 'Header Menu',
                'items' => [
                    ['label' => 'Home', 'type' => MenuItemType::Custom->value, 'url' => '/'],
                    ['label' => 'Shop', 'type' => MenuItemType::Custom->value, 'url' => '/search-products'],
                    ['label' => 'Categories', 'type' => MenuItemType::Custom->value, 'url' => '/categories'],
                    ['label' => 'Track Order', 'type' => MenuItemType::Custom->value, 'url' => '/track-order'],
                    ['label' => 'Coupons', 'type' => MenuItemType::Custom->value, 'url' => '/coupon'],
                ],
            ],
            'header_categories' => [
                'name' => 'Header Categories Menu',
                'items' => [
                    ['label' => 'All Categories', 'type' => MenuItemType::Custom->value, 'url' => '/categories'],
                ],
            ],
            'footer_1' => [
                'name' => 'Footer Useful Links',
                'items' => [
                    ['label' => 'About Us', 'type' => MenuItemType::Custom->value, 'url' => '/page/about-us'],
                    ['label' => 'Contact Us', 'type' => MenuItemType::Custom->value, 'url' => '/page/contact-us'],
                ],
            ],
            'footer_2' => [
                'name' => 'Footer Policies',
                'items' => [
                    ['label' => 'Privacy Policy', 'type' => MenuItemType::Custom->value, 'url' => '/page/privacy-policy'],
                    ['label' => 'Refund Policy', 'type' => MenuItemType::Custom->value, 'url' => '/page/refund-policy'],
                ],
            ],
            'footer_3' => [
                'name' => 'Footer Help',
                'items' => [
                    ['label' => 'Track Order', 'type' => MenuItemType::Custom->value, 'url' => '/track-order'],
                    ['label' => 'Sell on NIX', 'type' => MenuItemType::Custom->value, 'url' => '/seller/sign-up'],
                ],
            ],
            'mobile' => [
                'name' => 'Mobile Menu',
                'items' => [
                    ['label' => 'Home', 'type' => MenuItemType::Custom->value, 'url' => '/'],
                    ['label' => 'Categories', 'type' => MenuItemType::Custom->value, 'url' => '/categories'],
                    ['label' => 'Cart', 'type' => MenuItemType::Custom->value, 'url' => '/carts'],
                ],
            ],
            'account' => [
                'name' => 'Customer Account Menu',
                'items' => [
                    ['label' => 'Dashboard', 'type' => MenuItemType::Custom->value, 'url' => '/account'],
                    ['label' => 'Orders', 'type' => MenuItemType::Custom->value, 'url' => '/account/orders'],
                    ['label' => 'Wishlist', 'type' => MenuItemType::Custom->value, 'url' => '/account/wishlist'],
                    ['label' => 'Reviews', 'type' => MenuItemType::Custom->value, 'url' => '/account/reviews'],
                    ['label' => 'Refunds', 'type' => MenuItemType::Custom->value, 'url' => '/account/refunds'],
                    ['label' => 'Downloads', 'type' => MenuItemType::Custom->value, 'url' => '/account/downloads'],
                    ['label' => 'Settings', 'type' => MenuItemType::Custom->value, 'url' => '/account/profile'],
                    ['label' => 'Logout', 'type' => MenuItemType::Custom->value, 'url' => '/logout'],
                ],
            ],
        ];

        foreach ($definitions as $location => $config) {
            $menu = Menu::query()->updateOrCreate(
                ['location' => $location],
                ['name' => $config['name']],
            );

            if ($menu->items()->count() === 0) {
                foreach (array_values($config['items']) as $index => $item) {
                    MenuItem::query()->create([
                        'menu_id' => $menu->id,
                        'label' => $item['label'],
                        'type' => $item['type'],
                        'url' => $item['url'],
                        'sort_order' => $index,
                        'is_active' => true,
                    ]);
                }
            }
        }

        app(MenuCache::class)->forgetAll();
    }
}
