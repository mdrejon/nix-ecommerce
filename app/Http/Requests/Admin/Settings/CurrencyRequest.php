<?php

namespace App\Http\Requests\Admin\Settings;

use App\Enums\SymbolPosition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CurrencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.edit') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $currency = $this->route('currency');

        return [
            'name' => ['required', 'string', 'max:50'],
            'code' => ['required', 'string', 'size:3', Rule::unique('currencies', 'code')->ignore($currency)],
            'symbol' => ['required', 'string', 'max:10'],
            'custom_symbol' => ['nullable', 'string', 'max:10'],
            'exchange_rate' => ['required', 'numeric', 'gt:0'],
            'symbol_position' => ['required', Rule::enum(SymbolPosition::class)],
            'decimal_places' => ['required', 'integer', 'min:0', 'max:6'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
