<?php

namespace App\Http\Requests\Admin\Settings;

use App\Enums\TextDirection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LanguageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.edit') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtolower(trim((string) $this->input('code')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $language = $this->route('language');

        return [
            'name' => ['required', 'string', 'max:50'],
            'code' => ['required', 'string', 'max:10', Rule::unique('languages', 'code')->ignore($language)],
            'flag' => ['nullable', 'string', 'max:10'],
            'direction' => ['required', Rule::enum(TextDirection::class)],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
