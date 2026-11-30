<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Enums\AttributeType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('POST')
            ? ($this->user()?->can('products.create') ?? false)
            : ($this->user()?->can('products.edit') ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $attribute = $this->route('attribute');

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('attributes', 'slug')->ignore($attribute)],
            'type' => ['required', Rule::enum(AttributeType::class)],
            'is_filterable' => ['boolean'],
            'is_required' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'values' => ['nullable', 'array'],
            'values.*.id' => ['nullable', 'integer'],
            'values.*.value' => ['required', 'string', 'max:100'],
            'values.*.slug' => ['nullable', 'string', 'max:120'],
            'values.*.color_code' => ['nullable', 'string', 'max:20'],
            'values.*.image_id' => ['nullable', 'integer', 'exists:media,id'],
            'values.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
