<?php

namespace App\Http\Requests\Admin\Settings;

class InvoiceSettingsRequest extends SettingsGroupRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'logo_id' => ['nullable', 'integer', 'exists:media,id'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'footer_note' => ['nullable', 'string', 'max:500'],
            'show_tax_column' => ['boolean'],
            'document' => ['nullable', 'array'],
        ];
    }
}
