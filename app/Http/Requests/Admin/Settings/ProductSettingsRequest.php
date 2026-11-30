<?php

namespace App\Http\Requests\Admin\Settings;

use Illuminate\Validation\Rule;

class ProductSettingsRequest extends SettingsGroupRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled_types' => ['nullable', 'array'],
            'enabled_types.*' => ['string', Rule::in(['simple', 'variable', 'grouped', 'external'])],
            'require_approval' => ['boolean'],
            'reapprove_on_edit' => ['boolean'],
            'vendor_category_access' => ['nullable', Rule::in(['all', 'assigned'])],
            'category_based_commission' => ['boolean'],
            'measurement_weight' => ['nullable', 'string', 'max:15'],
            'measurement_dimension' => ['nullable', 'string', 'max:15'],
            'manage_stock' => ['boolean'],
            'hold_stock_minutes' => ['nullable', 'integer', 'min:0', 'max:10080'],
            'stock_threshold' => ['required', 'integer', 'min:0', 'max:10000'],
            'notify_low_stock' => ['boolean'],
            'notify_out_of_stock' => ['boolean'],
            'out_of_stock_visibility' => ['boolean'],
            'stock_display_format' => ['nullable', Rule::in(['always', 'low_only', 'never'])],
            'reviews_enabled' => ['boolean'],
            'review_requires_rating' => ['boolean'],
            'review_verified_label' => ['boolean'],
            'review_moderation' => ['boolean'],
            'wishlist' => ['boolean'],
            'compare' => ['boolean'],
            'coupons' => ['boolean'],
            'calculate_coupon' => ['nullable', Rule::in(['before_tax', 'after_tax'])],
            'chat' => ['boolean'],
            'vendor_shop_decoration' => ['boolean'],
            'vendor_customer_list' => ['boolean'],
            'show_vendor_phone' => ['boolean'],
        ];
    }
}
