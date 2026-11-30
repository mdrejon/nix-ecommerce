<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum MenuItemType: string
{
    use HasOptions;

    case Custom = 'custom';
    case Page = 'page';
    case Category = 'category';
    case Product = 'product';
    case Brand = 'brand';
    case Blog = 'blog';
    case Route = 'route';

    public function label(): string
    {
        return match ($this) {
            self::Custom => __('Custom URL'),
            self::Page => __('CMS Page'),
            self::Category => __('Category'),
            self::Product => __('Product'),
            self::Brand => __('Brand'),
            self::Blog => __('Blog'),
            self::Route => __('Named Route'),
        };
    }

    public function color(): string
    {
        return 'info';
    }
}
