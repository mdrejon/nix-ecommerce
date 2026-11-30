<?php

namespace App\Http\Requests\Admin\Settings;

class MaintenanceSettingsRequest extends SettingsGroupRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'message' => ['nullable', 'string', 'max:1000'],
            'secret' => ['nullable', 'string', 'max:120'],
            'allowed_ips' => ['nullable', 'array'],
            'allowed_ips.*' => ['ip'],
        ];
    }
}
