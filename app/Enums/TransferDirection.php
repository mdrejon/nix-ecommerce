<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TransferDirection: string
{
    use HasOptions;

    case Import = 'import';
    case Export = 'export';

    public function label(): string
    {
        return match ($this) {
            self::Import => __('Import'),
            self::Export => __('Export'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Import => 'primary',
            self::Export => 'info',
        };
    }
}
