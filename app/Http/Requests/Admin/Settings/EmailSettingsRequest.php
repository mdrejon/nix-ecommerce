<?php

namespace App\Http\Requests\Admin\Settings;

use Illuminate\Validation\Rule;

class EmailSettingsRequest extends SettingsGroupRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'protocol' => ['required', Rule::in(['smtp', 'sendmail', 'log', 'ses', 'mailgun'])],
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'encryption' => ['nullable', Rule::in(['tls', 'ssl', 'none', ''])],
            'from_address' => ['required', 'email', 'max:150'],
            'from_name' => ['required', 'string', 'max:150'],
        ];
    }
}
