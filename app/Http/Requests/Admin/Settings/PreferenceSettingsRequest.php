<?php

namespace App\Http\Requests\Admin\Settings;

use App\Enums\SymbolPosition;
use Illuminate\Validation\Rule;

class PreferenceSettingsRequest extends SettingsGroupRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date_format' => ['required', 'string', 'max:30'],
            'time_format' => ['nullable', 'string', 'max:30'],
            'date_separator' => ['nullable', 'string', 'max:5'],
            'default_timezone' => ['required', 'timezone:all'],
            'row_per_page' => ['required', 'integer', 'min:5', 'max:200'],
            'decimal_digits' => ['required', 'integer', 'min:0', 'max:6'],
            'hide_decimal' => ['boolean'],
            'thousand_separator' => ['nullable', 'string', 'max:5'],
            'symbol_position' => ['required', Rule::enum(SymbolPosition::class)],
            'file_size' => ['nullable', 'integer', 'min:128', 'max:102400'],
            'file_ext' => ['nullable', 'array'],
            'file_ext.*' => ['string', 'max:15'],
            'front_image_resolution' => ['nullable', 'string', 'max:30'],
            'phone_country_codes' => ['nullable', 'array'],
            'phone_country_codes.*' => ['string', 'max:5'],
            'guest_checkout' => ['boolean'],
            'password_min_length' => ['nullable', 'integer', 'min:6', 'max:64'],
            'password_require_mixed' => ['boolean'],
        ];
    }
}
