<?php

namespace Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInventorySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reduce_stock_on' => ['required', 'string', 'in:placed,paid'],
            'allow_negative' => ['required', 'boolean'],
            'default_location_id' => ['nullable', 'integer', 'exists:inventory_locations,id'],
            'order_fulfill' => ['required', 'string', 'in:default,highest'],
            'stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'notify_low_stock' => ['required', 'boolean'],
            'notify_out_of_stock' => ['required', 'boolean'],
        ];
    }
}
