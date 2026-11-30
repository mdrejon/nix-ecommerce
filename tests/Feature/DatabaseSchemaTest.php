<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_expected_core_and_module_tables_exist(): void
    {
        $expectedTables = [
            // Laravel / Auth base
            'users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks',
            'jobs', 'job_batches', 'failed_jobs', 'passkeys', 'personal_access_tokens',
            // Identity & Access
            'settings', 'activity_logs', 'permissions', 'roles',
            'model_has_permissions', 'model_has_roles', 'role_has_permissions',
            'otp_codes', 'impersonations', 'social_accounts',
            // MediaManager & Localization & GeoLocale
            'media', 'mediables', 'currencies', 'languages', 'translations', 'model_translations',
            'countries', 'states', 'cities',
            // Vendors
            'vendors', 'vendor_user', 'vendor_customers',
            // Catalog
            'categories', 'brands', 'units', 'attributes', 'attribute_values', 'attribute_category',
            'products', 'category_product', 'tags', 'product_tag',
            'product_attributes', 'product_attribute_values',
            'product_variations', 'product_variation_values',
            'product_relations', 'product_group_items', 'product_downloads',
            'custom_fields', 'custom_field_values', 'recently_viewed', 'data_transfers',
            // CMS & MenuBuilder & Marketing
            'pages', 'page_sections', 'sliders', 'slides', 'menus', 'menu_items', 'popups', 'subscribers',
            // Storefront, Coupons, Orders, Finance, Reviews, Notifications
            'addresses', 'carts', 'cart_items', 'wishlists', 'coupons', 'coupon_items', 'cart_coupons',
            'order_statuses', 'orders', 'order_addresses', 'sub_orders', 'order_items',
            'order_status_histories', 'order_notes', 'coupon_redemptions',
            'shipping_providers', 'shipments', 'shipment_items',
            'payment_gateways', 'payments', 'download_permissions',
            'wallets', 'transactions', 'withdrawal_methods', 'withdrawals',
            'reviews', 'notifications', 'email_templates', 'sms_templates',
            'notification_settings', 'notification_logs',
            // Feature & Optional Modules
            'shipping_zones', 'shipping_zone_locations', 'shipping_classes', 'shipping_methods',
            'tax_classes', 'tax_rates',
            'refund_reasons', 'refunds', 'refund_messages',
            'blog_categories', 'blog_posts',
            'ticket_departments', 'ticket_statuses', 'ticket_priorities', 'tickets', 'ticket_replies',
            'forms', 'form_submissions',
            'inventory_locations', 'product_stocks', 'stock_movements', 'suppliers',
            'purchase_orders', 'purchase_order_items', 'stock_transfers', 'stock_transfer_items',
            'daily_sales_stats',
            'delivery_men', 'delivery_assignments',
            'pos_sessions',
            'affiliates', 'affiliate_clicks', 'affiliate_referrals',
            'product_price_tiers', 'quote_requests',
            'subscription_plans', 'vendor_subscriptions',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing expected table: {$table}");
        }

        $this->assertTrue(Schema::hasColumns('users', [
            'phone', 'phone_verified_at', 'avatar_id', 'designation',
            'gender', 'birthday', 'status', 'locale', 'last_login_at', 'last_login_ip', 'deleted_at',
        ]));
        $this->assertTrue(Schema::hasColumns('roles', ['display_name', 'panel', 'is_system']));
        $this->assertTrue(Schema::hasColumns('orders', ['pos_session_id']));
        $this->assertTrue(Schema::hasColumns('products', ['tax_class_id', 'shipping_class_id']));
    }
}
