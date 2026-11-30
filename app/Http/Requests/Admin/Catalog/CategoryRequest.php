<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Enums\CategoryViewMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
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
        $category = $this->route('category');

        return [
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:191', Rule::unique('categories', 'slug')->ignore($category)],
            'description' => ['nullable', 'string', 'max:5000'],
            'icon_id' => ['nullable', 'integer', 'exists:media,id'],
            'image_id' => ['nullable', 'integer', 'exists:media,id'],
            'banner_id' => ['nullable', 'integer', 'exists:media,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'view_mode' => ['nullable', Rule::enum(CategoryViewMode::class)],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'is_searchable' => ['boolean'],
            'show_in_menu' => ['boolean'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'meta_title' => ['nullable', 'string', 'max:191'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
