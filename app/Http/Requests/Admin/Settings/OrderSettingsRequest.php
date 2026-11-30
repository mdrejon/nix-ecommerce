<?php

namespace App\Http\Requests\Admin\Settings;

class OrderSettingsRequest extends SettingsGroupRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'prefix' => ['required', 'string', 'max:15'],
            'invoice_prefix' => ['required', 'string', 'max:15'],
            'unpaid_timeout_minutes' => ['required', 'integer', 'min:0', 'max:43200'],
            'guest_order' => ['boolean'],
            'buy_now' => ['boolean'],
            'address_edit' => ['boolean'],
            'product_edit' => ['boolean'],
            'refund_enabled' => ['boolean'],
            'customer_cancel' => ['boolean'],
            'notify_mail_address' => ['nullable', 'email', 'max:150'],
            'disable_bulk_payment' => ['boolean'],
            'bulk_payment_user_roles' => ['nullable', 'array'],
            'bulk_pay_count' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
