<?php

namespace Modules\CMS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ThemeOptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.edit') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'primary_color' => ['required', 'string', 'max:30'],
            'secondary_color' => ['nullable', 'string', 'max:30'],
            'header_bg' => ['nullable', 'string', 'max:30'],
            'footer_bg' => ['nullable', 'string', 'max:30'],
            'font_family' => ['nullable', 'string', 'max:80'],
            'header_layout' => ['nullable', 'string', 'max:50'],
            'footer_layout' => ['nullable', 'string', 'max:50'],
        ];
    }
}
