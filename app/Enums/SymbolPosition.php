<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum SymbolPosition: string
{
    use HasOptions;

    case Before = 'before';
    case After = 'after';
    case BeforeSpace = 'before_space';
    case AfterSpace = 'after_space';

    public function label(): string
    {
        return match ($this) {
            self::Before => __('Before ($10)'),
            self::After => __('After (10$)'),
            self::BeforeSpace => __('Before with space ($ 10)'),
            self::AfterSpace => __('After with space (10 $)'),
        };
    }

    public function color(): string
    {
        return 'secondary';
    }
}
