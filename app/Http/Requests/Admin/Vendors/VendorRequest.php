<?php

namespace App\Http\Requests\Admin\Vendors;

use App\Enums\VendorStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class VendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('POST')
            ? ($this->user()?->can('vendors.create') ?? false)
            : ($this->user()?->can('vendors.edit') ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $vendor = $this->route('vendor');
        $isCreate = $this->isMethod('POST');

        return [
            'name' => ['required', 'string', 'max:150'],
            'formal_name' => ['nullable', 'string', 'max:191'],
            'slug' => ['nullable', 'string', 'max:191', Rule::unique('vendors', 'slug')->ignore($vendor)],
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
            'status' => ['required', Rule::enum(VendorStatus::class)],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_featured' => ['boolean'],
            'is_verified' => ['boolean'],
            'meta_title' => ['nullable', 'string', 'max:191'],
            'meta_description' => ['nullable', 'string', 'max:500'],

            // Owner fields when creating a vendor + owner in one form
            'owner_name' => [$isCreate ? 'required_without:owner_id' : 'nullable', 'string', 'max:150'],
            'owner_email' => [$isCreate ? 'required_without:owner_id' : 'nullable', 'email', 'max:191', 'unique:users,email'],
            'owner_phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'owner_password' => [$isCreate ? 'required_without:owner_id' : 'nullable', 'string', Password::defaults()],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
