<?php

namespace App\Http\Requests\Admin\Settings;

class SsoSettingsRequest extends SettingsGroupRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'google_enabled' => ['boolean'],
            'google_client_id' => ['nullable', 'string', 'max:255'],
            'google_client_secret' => ['nullable', 'string', 'max:255'],
            'facebook_enabled' => ['boolean'],
            'facebook_client_id' => ['nullable', 'string', 'max:255'],
            'facebook_client_secret' => ['nullable', 'string', 'max:255'],
        ];
    }
}
