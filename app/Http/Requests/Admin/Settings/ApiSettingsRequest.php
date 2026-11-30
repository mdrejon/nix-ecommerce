<?php

namespace App\Http\Requests\Admin\Settings;

class ApiSettingsRequest extends SettingsGroupRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'rate_limit' => ['required', 'integer', 'min:10', 'max:10000'],
            'access_token_required' => ['boolean'],
        ];
    }
}
