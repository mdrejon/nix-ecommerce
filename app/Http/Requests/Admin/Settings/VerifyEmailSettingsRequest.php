<?php

namespace App\Http\Requests\Admin\Settings;

use Illuminate\Validation\Rule;

class VerifyEmailSettingsRequest extends SettingsGroupRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'method' => ['required', Rule::in(['none', 'email', 'otp', 'both'])],
            'require_customer_email' => ['boolean'],
            'require_customer_phone' => ['boolean'],
            'require_vendor_email' => ['boolean'],
            'require_vendor_phone' => ['boolean'],
        ];
    }
}
