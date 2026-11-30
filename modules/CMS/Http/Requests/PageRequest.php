<?php

namespace Modules\CMS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        if ($this->is('vendor/*')) {
            return $user->isVendor();
        }

        return $this->isMethod('POST')
            ? $user->can('cms.create')
            : $user->can('cms.edit');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $page = $this->route('page');
        $vendorId = $this->is('vendor/*') ? $this->user()?->currentVendor()?->id : null;

        return [
            'title' => ['required', 'string', 'max:191'],
            'slug' => [
                'nullable',
                'string',
                'max:191',
                Rule::unique('pages', 'slug')
                    ->where(fn ($q) => $vendorId === null ? $q->whereNull('vendor_id') : $q->where('vendor_id', $vendorId))
                    ->ignore($page),
            ],
            'content' => ['nullable', 'string'],
            'layout' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
            'is_default_home' => ['boolean'],
            'meta_title' => ['nullable', 'string', 'max:191'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_image_id' => ['nullable', 'integer', 'exists:media,id'],
        ];
    }
}
