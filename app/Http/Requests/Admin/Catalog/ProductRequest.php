<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Enums\BackorderPolicy;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\WarrantyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('POST')
            ? ($this->user()?->can('products.create') ?? false)
            : ($this->user()?->can('products.edit') ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $manageStock = $this->boolean('manage_stock', true);
        $isDownloadable = $this->boolean('is_downloadable', false);
        $isExternal = $this->input('type') === ProductType::External->value;

        return [
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product)],
            'type' => ['required', Rule::enum(ProductType::class)],
            'is_virtual' => ['boolean'],
            'is_downloadable' => ['boolean'],
            'sku' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'short_description' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string'],
            'thumbnail_id' => ['nullable', 'integer', 'exists:media,id'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'regular_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:regular_price'],
            'sale_starts_at' => ['nullable', 'date'],
            'sale_ends_at' => ['nullable', 'date', 'after_or_equal:sale_starts_at'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'external_url' => [$isExternal ? 'required' : 'nullable', 'url', 'max:500'],
            'external_button_text' => ['nullable', 'string', 'max:100'],
            'tax_class_id' => ['nullable', 'integer'],
            'shipping_class_id' => ['nullable', 'integer'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'length' => ['nullable', 'numeric', 'min:0'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'manage_stock' => ['boolean'],
            'stock_qty' => [$manageStock ? 'required' : 'nullable', 'integer', 'min:0'],
            'stock_status' => ['nullable', Rule::enum(StockStatus::class)],
            'backorders' => ['nullable', Rule::enum(BackorderPolicy::class)],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'hide_stock' => ['boolean'],
            'sold_individually' => ['boolean'],
            'min_order_qty' => ['nullable', 'integer', 'min:1'],
            'max_order_qty' => ['nullable', 'integer', 'min:1'],
            'allow_cod' => ['boolean'],
            'estimated_delivery' => ['nullable', 'string', 'max:100'],
            'warranty_type' => ['nullable', Rule::enum(WarrantyType::class)],
            'warranty_period' => ['nullable', 'string', 'max:50'],
            'warranty_policy' => ['nullable', 'string', 'max:2000'],
            'purchase_note' => ['nullable', 'string', 'max:2000'],
            'available_from' => ['nullable', 'date'],
            'available_to' => ['nullable', 'date', 'after_or_equal:available_from'],
            'channels' => ['nullable', 'array'],
            'channels.*' => ['string', Rule::in(['web', 'pos'])],
            'download_limit' => ['nullable', 'integer', 'min:0'],
            'download_expiry_days' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['boolean'],
            'is_refundable' => ['boolean'],
            'refund_days' => ['nullable', 'integer', 'min:0'],
            'reviews_enabled' => ['boolean'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'meta_title' => ['nullable', 'string', 'max:191'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'meta_image_id' => ['nullable', 'integer', 'exists:media,id'],

            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'primary_category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'gallery_ids' => ['nullable', 'array'],
            'gallery_ids.*' => ['integer', 'exists:media,id'],
            'tags' => ['nullable', 'array'],
            'attributes' => ['nullable', 'array'],
            'attributes.*.attribute_id' => ['nullable', 'integer', 'exists:attributes,id'],
            'attributes.*.value_ids' => ['nullable', 'array'],
            'attributes.*.value_ids.*' => ['integer', 'exists:attribute_values,id'],
            'attributes.*.custom_name' => ['nullable', 'string', 'max:100'],
            'attributes.*.custom_values' => ['nullable', 'array'],
            'attributes.*.used_for_variation' => ['boolean'],
            'attributes.*.is_visible' => ['boolean'],
            'variation_attributes' => ['nullable', 'array'],
            'variation_attributes.*.attribute_id' => ['required', 'integer', 'exists:attributes,id'],
            'variation_attributes.*.value_ids' => ['required', 'array', 'min:1'],
            'variation_attributes.*.value_ids.*' => ['integer', 'exists:attribute_values,id'],
            'variations' => ['nullable', 'array'],
            'variations.*.id' => ['nullable', 'integer'],
            'variations.*.values' => ['required', 'array', 'min:1'],
            'variations.*.sku' => ['nullable', 'string', 'max:100'],
            'variations.*.barcode' => ['nullable', 'string', 'max:100'],
            'variations.*.regular_price' => ['required', 'numeric', 'min:0'],
            'variations.*.sale_price' => ['nullable', 'numeric', 'min:0'],
            'variations.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'variations.*.stock_qty' => ['nullable', 'integer', 'min:0'],
            'variations.*.stock_status' => ['nullable', Rule::enum(StockStatus::class)],
            'variations.*.weight' => ['nullable', 'numeric', 'min:0'],
            'variations.*.image_id' => ['nullable', 'integer', 'exists:media,id'],
            'variations.*.is_active' => ['boolean'],
            'related_product_ids' => ['nullable', 'array'],
            'related_product_ids.*' => ['integer', 'exists:products,id'],
            'upsell_product_ids' => ['nullable', 'array'],
            'upsell_product_ids.*' => ['integer', 'exists:products,id'],
            'cross_sell_product_ids' => ['nullable', 'array'],
            'cross_sell_product_ids.*' => ['integer', 'exists:products,id'],
            'group_items' => ['nullable', 'array'],
            'group_items.*.child_product_id' => ['required', 'integer', 'exists:products,id'],
            'group_items.*.child_variation_id' => ['nullable', 'integer', 'exists:product_variations,id'],
            'group_items.*.qty' => ['required', 'integer', 'min:1'],
            'downloads' => [$isDownloadable ? 'required' : 'nullable', 'array', ...($isDownloadable ? ['min:1'] : [])],
            'downloads.*.name' => ['required', 'string', 'max:191'],
            'downloads.*.variation_id' => ['nullable', 'integer', 'exists:product_variations,id'],
            'downloads.*.media_id' => ['nullable', 'integer', 'exists:media,id', 'required_without:downloads.*.external_url'],
            'downloads.*.external_url' => ['nullable', 'url', 'max:500', 'required_without:downloads.*.media_id'],
            'downloads.*.download_limit' => ['nullable', 'integer', 'min:0'],
            'downloads.*.expiry_days' => ['nullable', 'integer', 'min:0'],
            'custom_fields' => ['nullable', 'array'],
        ];
    }
}
