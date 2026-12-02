<?php

namespace App\Support\Menu;

class AdminMenu
{
    public static function register(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'icon' => 'fas fa-home',
            'route' => 'admin.dashboard',
            'active' => 'admin.dashboard',
            'order' => 10,
        ]);

        // Personnel
        $menu->add('admin', [
            'key' => 'personnel',
            'label' => 'Personnel',
            'icon' => 'fas fa-users',
            'order' => 20,
        ]);
        $menu->add('admin', [
            'key' => 'personnel.create',
            'parent' => 'personnel',
            'label' => 'Add User',
            'route' => 'admin.users.create',
            'active' => 'admin.users.create',
            'permission' => 'users.create',
            'order' => 10,
        ]);
        $menu->add('admin', [
            'key' => 'personnel.users',
            'parent' => 'personnel',
            'label' => 'All Users',
            'route' => 'admin.users.index',
            'active' => ['admin.users.index', 'admin.users.edit', 'admin.users.ledger'],
            'permission' => 'users.view',
            'order' => 20,
        ]);
        $menu->add('admin', [
            'key' => 'personnel.customers',
            'parent' => 'personnel',
            'label' => 'Customers',
            'route' => 'admin.customers.index',
            'active' => 'admin.customers.*',
            'permission' => 'customers.view',
            'order' => 30,
        ]);
        $menu->add('admin', [
            'key' => 'personnel.activity',
            'parent' => 'personnel',
            'label' => 'Login Activities',
            'route' => 'admin.users.activity',
            'active' => 'admin.users.activity',
            'permission' => 'users.view',
            'order' => 40,
        ]);
        $menu->add('admin', [
            'key' => 'personnel.roles',
            'parent' => 'personnel',
            'label' => 'Roles & Permissions',
            'route' => 'admin.roles.index',
            'active' => 'admin.roles.*',
            'permission' => 'roles.view',
            'order' => 50,
        ]);

        // Products
        $menu->add('admin', [
            'key' => 'products',
            'label' => 'Products',
            'icon' => 'fas fa-cube',
            'order' => 30,
        ]);
        $menu->add('admin', [
            'key' => 'products.create',
            'parent' => 'products',
            'label' => 'Add Product',
            'route' => 'admin.products.create',
            'active' => 'admin.products.create',
            'permission' => 'products.create',
            'order' => 10,
        ]);
        $menu->add('admin', [
            'key' => 'products.all',
            'parent' => 'products',
            'label' => 'All Products',
            'route' => 'admin.products.index',
            'active' => 'admin.products.index',
            'permission' => 'products.view',
            'order' => 20,
        ]);
        $menu->add('admin', [
            'key' => 'products.pending',
            'parent' => 'products',
            'label' => 'Pending Products',
            'route' => 'admin.products.pending',
            'active' => 'admin.products.pending',
            'permission' => 'products.approve',
            'order' => 30,
        ]);
        $menu->add('admin', [
            'key' => 'products.categories',
            'parent' => 'products',
            'label' => 'Categories',
            'route' => 'admin.categories.index',
            'active' => 'admin.categories.*',
            'permission' => 'products.view',
            'order' => 40,
        ]);
        $menu->add('admin', [
            'key' => 'products.brands',
            'parent' => 'products',
            'label' => 'Brands',
            'route' => 'admin.brands.index',
            'active' => 'admin.brands.*',
            'permission' => 'products.view',
            'order' => 50,
        ]);
        $menu->add('admin', [
            'key' => 'products.units',
            'parent' => 'products',
            'label' => 'Units',
            'route' => 'admin.units.index',
            'active' => 'admin.units.*',
            'permission' => 'products.view',
            'order' => 55,
        ]);
        $menu->add('admin', [
            'key' => 'products.attributes',
            'parent' => 'products',
            'label' => 'Attributes',
            'route' => 'admin.attributes.index',
            'active' => 'admin.attributes.*',
            'permission' => 'products.view',
            'order' => 60,
        ]);
        $menu->add('admin', [
            'key' => 'products.reviews',
            'parent' => 'products',
            'label' => 'Reviews',
            'route' => 'admin.reviews.index',
            'active' => 'admin.reviews.*',
            'permission' => 'products.view',
            'order' => 70,
        ]);

        // Barcode
        $menu->add('admin', [
            'key' => 'barcode',
            'label' => 'Barcode',
            'icon' => 'fas fa-barcode',
            'order' => 50,
        ]);
        $menu->add('admin', [
            'key' => 'barcode.product',
            'parent' => 'barcode',
            'label' => 'Product',
            'route' => 'admin.barcode.product',
            'active' => 'admin.barcode.product',
            'permission' => 'products.view',
            'order' => 10,
        ]);
        $menu->add('admin', [
            'key' => 'barcode.settings',
            'parent' => 'barcode',
            'label' => 'Settings',
            'route' => 'admin.barcode.settings',
            'active' => 'admin.barcode.settings',
            'permission' => 'settings.edit',
            'order' => 20,
        ]);

        // Orders
        $menu->add('admin', [
            'key' => 'orders',
            'label' => 'Orders',
            'icon' => 'fas fa-shopping-bag',
            'order' => 60,
        ]);
        $menu->add('admin', [
            'key' => 'orders.all',
            'parent' => 'orders',
            'label' => 'All Orders',
            'route' => 'admin.orders.index',
            'active' => 'admin.orders.*',
            'permission' => 'orders.view',
            'order' => 10,
        ]);
        $menu->add('admin', [
            'key' => 'orders.statuses',
            'parent' => 'orders',
            'label' => 'Order Statuses',
            'route' => 'admin.order-statuses.index',
            'active' => 'admin.order-statuses.*',
            'permission' => 'orders.view',
            'order' => 15,
        ]);
        $menu->add('admin', [
            'key' => 'orders.transactions',
            'parent' => 'orders',
            'label' => 'Transactions',
            'route' => 'admin.transactions.index',
            'active' => 'admin.transactions.*',
            'permission' => 'finance.view',
            'order' => 20,
        ]);

        // Vendors
        $menu->add('admin', [
            'key' => 'vendors',
            'label' => 'Vendors',
            'icon' => 'fas fa-user-plus',
            'order' => 70,
        ]);
        $menu->add('admin', [
            'key' => 'vendors.create',
            'parent' => 'vendors',
            'label' => 'Add Vendor',
            'route' => 'admin.vendors.create',
            'active' => 'admin.vendors.create',
            'permission' => 'vendors.create',
            'order' => 10,
        ]);
        $menu->add('admin', [
            'key' => 'vendors.all',
            'parent' => 'vendors',
            'label' => 'All Vendors',
            'route' => 'admin.vendors.index',
            'active' => 'admin.vendors.index',
            'permission' => 'vendors.view',
            'order' => 20,
        ]);
        $menu->add('admin', [
            'key' => 'vendors.customers',
            'parent' => 'vendors',
            'label' => 'Customers',
            'route' => 'admin.customers.index',
            'active' => 'admin.customers.*',
            'permission' => 'customers.view',
            'order' => 30,
        ]);
        $menu->add('admin', [
            'key' => 'vendors.withdrawals',
            'parent' => 'vendors',
            'label' => 'Withdrawals',
            'route' => 'admin.withdrawals.index',
            'active' => 'admin.withdrawals.*',
            'permission' => 'finance.view',
            'order' => 40,
        ]);

        // Marketing
        $menu->add('admin', [
            'key' => 'marketing',
            'label' => 'Marketing',
            'icon' => 'fas fa-bullhorn',
            'order' => 90,
        ]);
        $menu->add('admin', [
            'key' => 'marketing.coupons_create',
            'parent' => 'marketing',
            'label' => 'Add Coupon',
            'route' => 'admin.coupons.create',
            'active' => 'admin.coupons.create',
            'permission' => 'marketing.create',
            'order' => 10,
        ]);
        $menu->add('admin', [
            'key' => 'marketing.coupons',
            'parent' => 'marketing',
            'label' => 'All Coupons',
            'route' => 'admin.coupons.index',
            'active' => 'admin.coupons.index',
            'permission' => 'marketing.view',
            'order' => 20,
        ]);
        $menu->add('admin', [
            'key' => 'marketing.redeems',
            'parent' => 'marketing',
            'label' => 'Coupon Redeems',
            'route' => 'admin.coupon-redeems.index',
            'active' => 'admin.coupon-redeems.*',
            'permission' => 'marketing.view',
            'order' => 30,
        ]);
        $menu->add('admin', [
            'key' => 'marketing.popups_create',
            'parent' => 'marketing',
            'label' => 'Add Popup',
            'route' => 'admin.popups.create',
            'active' => 'admin.popups.create',
            'permission' => 'marketing.create',
            'order' => 40,
        ]);
        $menu->add('admin', [
            'key' => 'marketing.popups',
            'parent' => 'marketing',
            'label' => 'All Popups',
            'route' => 'admin.popups.index',
            'active' => 'admin.popups.index',
            'permission' => 'marketing.view',
            'order' => 50,
        ]);
        $menu->add('admin', [
            'key' => 'marketing.subscribers',
            'parent' => 'marketing',
            'label' => 'All Subscribers',
            'route' => 'admin.subscribers.index',
            'active' => 'admin.subscribers.*',
            'permission' => 'marketing.view',
            'order' => 60,
        ]);

        // Tools
        $menu->add('admin', [
            'key' => 'tools',
            'label' => 'Tools',
            'icon' => 'fas fa-cogs',
            'order' => 160,
        ]);
        $menu->add('admin', [
            'key' => 'tools.otp_logs',
            'parent' => 'tools',
            'label' => 'OTP Log',
            'route' => 'admin.otp-logs.index',
            'active' => 'admin.otp-logs.*',
            'permission' => 'tools.view',
            'order' => 10,
        ]);
        $menu->add('admin', [
            'key' => 'tools.imports',
            'parent' => 'tools',
            'label' => 'Import',
            'route' => 'admin.imports.index',
            'active' => 'admin.imports.*',
            'permission' => 'tools.view',
            'order' => 20,
        ]);
        $menu->add('admin', [
            'key' => 'tools.import_users',
            'parent' => 'tools',
            'label' => 'Import Users',
            'route' => 'admin.users.import',
            'active' => 'admin.users.import*',
            'permission' => 'tools.edit',
            'order' => 25,
        ]);
        $menu->add('admin', [
            'key' => 'tools.exports',
            'parent' => 'tools',
            'label' => 'Export',
            'route' => 'admin.exports.index',
            'active' => 'admin.exports.*',
            'permission' => 'tools.view',
            'order' => 30,
        ]);
        $menu->add('admin', [
            'key' => 'tools.notification_logs',
            'parent' => 'tools',
            'label' => 'Notification Log',
            'route' => 'admin.notifications.logs',
            'active' => 'admin.notifications.logs',
            'permission' => 'tools.view',
            'order' => 40,
        ]);

        // Configurations
        $menu->add('admin', [
            'key' => 'configurations',
            'label' => 'Configurations',
            'icon' => 'fas fa-cog',
            'order' => 170,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.general',
            'parent' => 'configurations',
            'label' => 'General Settings',
            'route' => 'admin.settings.general',
            'active' => 'admin.settings.general',
            'permission' => 'settings.view',
            'order' => 10,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.preference',
            'parent' => 'configurations',
            'label' => 'Preference',
            'route' => 'admin.settings.preference',
            'active' => 'admin.settings.preference',
            'permission' => 'settings.view',
            'order' => 15,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.maintenance',
            'parent' => 'configurations',
            'label' => 'Maintenance Mode',
            'route' => 'admin.settings.maintenance',
            'active' => 'admin.settings.maintenance',
            'permission' => 'settings.view',
            'order' => 17,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.orders',
            'parent' => 'configurations',
            'label' => 'Orders',
            'route' => 'admin.settings.order',
            'active' => 'admin.settings.order',
            'permission' => 'settings.view',
            'order' => 20,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.products',
            'parent' => 'configurations',
            'label' => 'Products',
            'route' => 'admin.settings.product',
            'active' => 'admin.settings.product',
            'permission' => 'settings.view',
            'order' => 30,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.invoices',
            'parent' => 'configurations',
            'label' => 'Invoices',
            'route' => 'admin.settings.invoice',
            'active' => 'admin.settings.invoice',
            'permission' => 'settings.view',
            'order' => 35,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.currencies',
            'parent' => 'configurations',
            'label' => 'Currencies',
            'route' => 'admin.currencies.index',
            'active' => 'admin.currencies.*',
            'permission' => 'settings.view',
            'order' => 40,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.payment_gateways',
            'parent' => 'configurations',
            'label' => 'Payment Gateways',
            'route' => 'admin.payment-gateways.index',
            'active' => 'admin.payment-gateways.*',
            'permission' => 'settings.view',
            'order' => 42,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.languages',
            'parent' => 'configurations',
            'label' => 'Languages',
            'route' => 'admin.languages.index',
            'active' => 'admin.languages.*',
            'permission' => 'settings.view',
            'order' => 45,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.verify_email',
            'parent' => 'configurations',
            'label' => 'Verification',
            'route' => 'admin.settings.verify-email',
            'active' => 'admin.settings.verify-email',
            'permission' => 'settings.view',
            'order' => 75,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.api_settings',
            'parent' => 'configurations',
            'label' => 'API Settings',
            'route' => 'admin.settings.api',
            'active' => 'admin.settings.api',
            'permission' => 'settings.view',
            'order' => 110,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.api_keys',
            'parent' => 'configurations',
            'label' => 'API Keys',
            'route' => 'admin.api-keys.index',
            'active' => 'admin.api-keys.*',
            'permission' => 'settings.view',
            'order' => 115,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.sso',
            'parent' => 'configurations',
            'label' => 'SSO Service',
            'route' => 'admin.settings.sso.edit',
            'active' => 'admin.settings.sso.*',
            'permission' => 'settings.view',
            'order' => 118,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.accounts',
            'parent' => 'configurations',
            'label' => 'Accounts',
            'route' => 'admin.settings.account',
            'active' => 'admin.settings.account',
            'permission' => 'settings.view',
            'order' => 70,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.email',
            'parent' => 'configurations',
            'label' => 'Emails',
            'route' => 'admin.settings.email',
            'active' => 'admin.settings.email',
            'permission' => 'settings.view',
            'order' => 80,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.email_templates',
            'parent' => 'configurations',
            'label' => 'Email Templates',
            'route' => 'admin.email-templates.index',
            'active' => 'admin.email-templates.*',
            'permission' => 'settings.view',
            'order' => 82,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.notifications',
            'parent' => 'configurations',
            'label' => 'Notification Settings',
            'route' => 'admin.notifications.settings',
            'active' => 'admin.notifications.settings*',
            'permission' => 'settings.view',
            'order' => 85,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.sms',
            'parent' => 'configurations',
            'label' => 'Sms',
            'route' => 'admin.sms.configs',
            'active' => 'admin.sms.configs*',
            'permission' => 'settings.view',
            'order' => 90,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.sms_templates',
            'parent' => 'configurations',
            'label' => 'SMS Templates',
            'route' => 'admin.sms.templates.index',
            'active' => 'admin.sms.templates.*',
            'permission' => 'settings.view',
            'order' => 92,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.custom_fields',
            'parent' => 'configurations',
            'label' => 'Custom Fields',
            'route' => 'admin.custom-fields.index',
            'active' => 'admin.custom-fields.*',
            'permission' => 'settings.view',
            'order' => 100,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.system_info',
            'parent' => 'configurations',
            'label' => 'System Info',
            'route' => 'admin.system-info',
            'active' => 'admin.system-info',
            'permission' => 'tools.view',
            'order' => 120,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.system_update',
            'parent' => 'configurations',
            'label' => 'System Update',
            'route' => 'admin.system-update',
            'active' => 'admin.system-update',
            'permission' => 'tools.view',
            'order' => 130,
        ]);
        $menu->add('admin', [
            'key' => 'configurations.maintenance',
            'parent' => 'configurations',
            'label' => 'Migration & Settings',
            'route' => 'admin.tools.maintenance',
            'active' => 'admin.tools.maintenance*',
            'role' => 'super-admin',
            'order' => 140,
        ]);

        // Addon Manager
        $menu->add('admin', [
            'key' => 'addons',
            'label' => 'Addon Manager',
            'icon' => 'fas fa-plug',
            'route' => 'admin.addons.index',
            'active' => 'admin.addons.*',
            'permission' => 'tools.view',
            'order' => 200,
        ]);
    }
}
