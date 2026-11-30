<?php

namespace App\Http\Requests\Admin\Settings;

class GeneralSettingsRequest extends SettingsGroupRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:150'],
            'site_short_name' => ['nullable', 'string', 'max:30'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'company_email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_street' => ['nullable', 'string', 'max:255'],
            'company_city' => ['nullable', 'string', 'max:100'],
            'company_state' => ['nullable', 'string', 'max:100'],
            'company_zip_code' => ['nullable', 'string', 'max:30'],
            'company_country' => ['nullable', 'string', 'max:10'],
            'company_tax_id' => ['nullable', 'string', 'max:80'],
            'company_logo_id' => ['nullable', 'integer', 'exists:media,id'],
            'logo_light_id' => ['nullable', 'integer', 'exists:media,id'],
            'logo_dark_id' => ['nullable', 'integer', 'exists:media,id'],
            'favicon_id' => ['nullable', 'integer', 'exists:media,id'],
            'default_currency' => ['nullable', 'string', 'size:3'],
            'default_language' => ['nullable', 'string', 'max:10'],
            'default_country' => ['nullable', 'string', 'max:10'],
            'default_timezone' => ['nullable', 'timezone:all'],
            'copyright_text' => ['nullable', 'string', 'max:255'],
            'social_links' => ['nullable', 'array'],
            'social_links.*' => ['nullable', 'string', 'max:255'],
        ];
    }
}
