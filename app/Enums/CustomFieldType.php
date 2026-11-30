<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CustomFieldType: string
{
    use HasOptions;

    case Text = 'text';
    case Textarea = 'textarea';
    case Number = 'number';
    case Email = 'email';
    case Url = 'url';
    case Select = 'select';
    case Checkbox = 'checkbox';
    case Radio = 'radio';
    case Date = 'date';
    case File = 'file';

    public function label(): string
    {
        return match ($this) {
            self::Text => __('Text'),
            self::Textarea => __('Textarea'),
            self::Number => __('Number'),
            self::Email => __('Email'),
            self::Url => __('URL'),
            self::Select => __('Select'),
            self::Checkbox => __('Checkbox'),
            self::Radio => __('Radio'),
            self::Date => __('Date'),
            self::File => __('File'),
        };
    }

    public function color(): string
    {
        return 'info';
    }
}
