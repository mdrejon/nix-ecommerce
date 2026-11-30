<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum AttributeType: string
{
    use HasOptions;

    case Select = 'select';
    case Color = 'color';
    case Button = 'button';
    case Image = 'image';
    case Text = 'text';

    public function label(): string
    {
        return match ($this) {
            self::Select => __('Select'),
            self::Color => __('Color'),
            self::Button => __('Button'),
            self::Image => __('Image'),
            self::Text => __('Text'),
        };
    }

    public function color(): string
    {
        return 'info';
    }
}
