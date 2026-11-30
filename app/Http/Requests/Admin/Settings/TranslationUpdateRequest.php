<?php

namespace App\Http\Requests\Admin\Settings;

use Illuminate\Foundation\Http\FormRequest;

class TranslationUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.edit') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.key' => ['required', 'string', 'max:500'],
            'translations.*.value' => ['required', 'string', 'max:5000'],
            'translations.*.group' => ['nullable', 'string', 'max:50'],
        ];
    }
}
