<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum HomeSectionComponent: string
{
    use HasOptions;

    case Slider = 'slider';
    case CategoryGrid = 'category_grid';
    case ProductTabsGrid = 'product_tabs_grid';
    case ProductGridWithSidebar = 'product_grid_with_sidebar';
    case ProductCarousel = 'product_carousel';
    case FlashSale = 'flash_sale';
    case CtaBanner = 'cta_banner';
    case IconboxGrid = 'iconbox_grid';
    case Brands = 'brands';
    case VendorList = 'vendor_list';
    case Newsletter = 'newsletter';
    case Blogs = 'blogs';
    case CustomBlock = 'custom_block';

    public function label(): string
    {
        return match ($this) {
            self::Slider => __('Slider'),
            self::CategoryGrid => __('Category Grid'),
            self::ProductTabsGrid => __('Product Tabs Grid'),
            self::ProductGridWithSidebar => __('Product Grid with Sidebar'),
            self::ProductCarousel => __('Product Carousel'),
            self::FlashSale => __('Flash Sale'),
            self::CtaBanner => __('CTA Banner'),
            self::IconboxGrid => __('Icon Box Grid'),
            self::Brands => __('Brands'),
            self::VendorList => __('Vendor List'),
            self::Newsletter => __('Newsletter'),
            self::Blogs => __('Blogs'),
            self::CustomBlock => __('Custom HTML Block'),
        };
    }

    public function color(): string
    {
        return 'info';
    }
}
