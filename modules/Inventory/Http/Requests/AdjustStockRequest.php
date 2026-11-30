<?php

namespace Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdjustStockRequest extends FormRequest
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
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variation_id' => ['nullable', 'integer', 'exists:product_variations,id'],
            'location_id' => ['required', 'integer', 'exists:inventory_locations,id'],
            'adjust_type' => ['nullable', 'string', 'in:add,subtract,increase,decrease,adjust,available,unavailable'],
            'quantity' => ['required', 'integer', 'not_in:0'],
            'reason' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function resolvedQtyChange(): int
    {
        $qty = (int) $this->input('quantity');
        $type = $this->input('adjust_type');

        if (in_array($type, ['subtract', 'decrease', 'unavailable'], true)) {
            return -abs($qty);
        }

        if (in_array($type, ['add', 'increase', 'available'], true)) {
            return abs($qty);
        }

        return $qty;
    }

    public function resolvedNote(): ?string
    {
        $parts = array_filter([
            $this->filled('reason') ? trim((string) $this->input('reason')) : null,
            $this->filled('note') ? trim((string) $this->input('note')) : null,
        ]);

        return $parts !== [] ? implode(': ', $parts) : null;
    }
}
