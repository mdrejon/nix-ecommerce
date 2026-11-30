<?php

namespace Database\Seeders;

use App\Support\Settings\SettingsRepository;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Seed default settings from DATABASE_STRUCTURE §10.
     */
    public function run(): void
    {
        $settings = app(SettingsRepository::class);

        $defaults = [
            'general.site_name' => 'NIX eCommerce',
            'general.default_currency' => 'BDT',
            'general.default_language' => 'en',
            'general.social_links' => [],
            'preference.date_format' => 'd M Y',
            'preference.default_timezone' => 'Asia/Dhaka',
            'preference.row_per_page' => 25,
            'preference.decimal_digits' => 2,
            'preference.hide_decimal' => false,
            'preference.thousand_separator' => ',',
            'preference.symbol_position' => 'before',
            'preference.file_size' => 5120,
            'preference.file_ext' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'pdf', 'zip'],
            'preference.phone_country_codes' => ['BD'],
            'order.prefix' => 'NIX-',
            'order.guest_order' => true,
            'order.buy_now' => true,
            'order.address_edit' => true,
            'order.product_edit' => false,
            'order.refund_enabled' => true,
            'order.unpaid_timeout_minutes' => 60,
            'order.customer_cancel' => true,
            'order.invoice_prefix' => 'INV-',
            'vendor.default_commission_rate' => 10,
            'vendor.earning_hold_days' => 7,
            'vendor.tax_receiver' => 'vendor',
            'vendor.shipping_receiver' => 'vendor',
            'vendor.kyc_required' => false,
            'withdrawal.min_amount' => 500,
            'withdrawal.fee_type' => 'fixed',
            'withdrawal.fee' => 0,
            'withdrawal.enabled_methods' => ['bank', 'bkash'],
            'payment.unpaid_timeout_minutes' => 60,
            'product.require_approval' => true,
            'product.reapprove_on_edit' => false,
            'product.category_based_commission' => true,
            'product.measurement_weight' => 'kg',
            'product.measurement_dimension' => 'cm',
            'product.manage_stock' => true,
            'product.stock_threshold' => 5,
            'product.reviews_enabled' => true,
            'product.review_moderation' => true,
            'refund.default_days' => 7,
            'inventory.reduce_stock_on' => 'placed',
            'inventory.allow_negative' => false,
            'coupon.allow_multiple' => true,
            'media.max_upload_kb' => 5120,
        ];

        foreach ($defaults as $key => $value) {
            if ($settings->get($key) === null) {
                $settings->set($key, $value);
            }
        }
    }
}
