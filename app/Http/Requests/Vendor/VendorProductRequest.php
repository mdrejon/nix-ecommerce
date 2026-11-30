<?php

namespace App\Http\Requests\Vendor;

use App\Http\Requests\Admin\Catalog\ProductRequest;
use App\Models\Product;
use Illuminate\Support\Arr;

class VendorProductRequest extends ProductRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $vendor = $user?->currentVendor();

        if ($user === null || $vendor === null) {
            return false;
        }

        $product = $this->route('product');
        if ($product instanceof Product && (int) $product->vendor_id !== (int) $vendor->id) {
            return false;
        }

        return $this->isMethod('POST')
            ? $user->can('vendor.products.create')
            : $user->can('vendor.products.edit');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return Arr::except(parent::rules(), ['vendor_id', 'is_featured']);
    }
}
