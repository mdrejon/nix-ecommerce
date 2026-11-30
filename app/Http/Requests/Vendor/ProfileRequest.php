<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isVendor() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $vendor = $this->user()?->currentVendor();
        $vendorId = $vendor?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'formal_name' => ['nullable', 'string', 'max:191'],
            'slug' => ['nullable', 'string', 'max:191', Rule::unique('vendors', 'slug')->ignore($vendorId)],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'logo_id' => ['nullable', 'integer', 'exists:media,id'],
            'cover_id' => ['nullable', 'integer', 'exists:media,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['nullable', 'string', 'max:255'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'city_name' => ['nullable', 'string', 'max:100'],
            'zip' => ['nullable', 'string', 'max:20'],
            'social_links' => ['nullable', 'array'],
            'meta_title' => ['nullable', 'string', 'max:191'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'vacation_mode' => ['boolean'],
            'policies' => ['nullable', 'array'],
        ];
    }
}
