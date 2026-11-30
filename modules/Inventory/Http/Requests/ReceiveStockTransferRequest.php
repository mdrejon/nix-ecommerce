<?php

namespace Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveStockTransferRequest extends FormRequest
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
            'items' => ['nullable', 'array'],
            'items.*.stock_transfer_item_id' => ['required_with:items', 'integer', 'exists:stock_transfer_items,id'],
            'items.*.receive_qty' => ['required_with:items', 'integer', 'min:0'],
        ];
    }
}
