<?php

namespace App\Support\Menu;

class VendorMenu
{
    public static function register(MenuRegistry $menu): void
    {
        $menu->add('vendor', [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'icon' => 'fas fa-home',
            'route' => 'vendor.dashboard',
            'active' => 'vendor.dashboard',
            'order' => 10,
        ]);

        $menu->add('vendor', [
            'key' => 'products',
            'label' => 'Products',
            'icon' => 'fas fa-cube',
            'route' => 'vendor.products.index',
            'active' => 'vendor.products.*',
            'permission' => 'vendor.products.view',
            'order' => 20,
        ]);

        $menu->add('vendor', [
            'key' => 'orders',
            'label' => 'Orders',
            'icon' => 'fas fa-shopping-bag',
            'route' => 'vendor.orders.index',
            'active' => 'vendor.orders.*',
            'permission' => 'vendor.orders.view',
            'order' => 30,
        ]);

        $menu->add('vendor', [
            'key' => 'barcode',
            'label' => 'Barcode',
            'icon' => 'fas fa-barcode',
            'route' => 'vendor.barcode.product',
            'active' => 'vendor.barcode.*',
            'permission' => 'vendor.products.view',
            'order' => 40,
        ]);

        $menu->add('vendor', [
            'key' => 'customers',
            'label' => 'Customers',
            'icon' => 'fas fa-users',
            'route' => 'vendor.customers.index',
            'active' => 'vendor.customers.*',
            'permission' => 'vendor.customers.view',
            'order' => 60,
        ]);

        $menu->add('vendor', [
            'key' => 'withdrawals',
            'label' => 'Withdrawals',
            'icon' => 'far fa-credit-card',
            'route' => 'vendor.withdrawals.index',
            'active' => 'vendor.withdrawals.*',
            'permission' => 'vendor.withdrawals.view',
            'order' => 70,
        ]);

        $menu->add('vendor', [
            'key' => 'coupons',
            'label' => 'Coupons',
            'icon' => 'fas fa-ticket-alt',
            'route' => 'vendor.coupons.index',
            'active' => 'vendor.coupons.*',
            'permission' => 'vendor.coupons.view',
            'order' => 80,
        ]);

        $menu->add('vendor', [
            'key' => 'transactions',
            'label' => 'Transactions',
            'icon' => 'fas fa-exchange-alt',
            'route' => 'vendor.transactions.index',
            'active' => 'vendor.transactions.*',
            'permission' => 'vendor.transactions.view',
            'order' => 90,
        ]);

        $menu->add('vendor', [
            'key' => 'export_products',
            'label' => 'Export Products',
            'icon' => 'fas fa-download',
            'route' => 'vendor.products.export',
            'active' => 'vendor.products.export',
            'permission' => 'vendor.products.view',
            'order' => 110,
        ]);

        $menu->add('vendor', [
            'key' => 'import_products',
            'label' => 'Import Products',
            'icon' => 'fas fa-download',
            'route' => 'vendor.products.import',
            'active' => 'vendor.products.import',
            'permission' => 'vendor.products.create',
            'order' => 130,
        ]);

        $menu->add('vendor', [
            'key' => 'reviews',
            'label' => 'Reviews',
            'icon' => 'fas fa-star',
            'route' => 'vendor.reviews.index',
            'active' => 'vendor.reviews.*',
            'permission' => 'vendor.reviews.view',
            'order' => 140,
        ]);

        $menu->add('vendor', [
            'key' => 'notifications',
            'label' => 'Notifications',
            'icon' => 'fas fa-bell',
            'route' => 'vendor.notifications.index',
            'active' => 'vendor.notifications.*',
            'order' => 145,
        ]);

        $menu->add('vendor', [
            'key' => 'staff',
            'label' => 'Staff',
            'icon' => 'fas fa-user-shield',
            'route' => 'vendor.staff.index',
            'active' => 'vendor.staff.*',
            'permission' => 'vendor.staff.view',
            'order' => 150,
        ]);

        $menu->add('vendor', [
            'key' => 'profile',
            'label' => 'Shop Profile',
            'icon' => 'fas fa-store',
            'route' => 'vendor.profile.edit',
            'active' => 'vendor.profile.*',
            'permission' => 'vendor.profile.view',
            'order' => 160,
        ]);

        $menu->add('vendor', [
            'key' => 'activity',
            'label' => 'Activity Log',
            'icon' => 'fas fa-history',
            'route' => 'vendor.activity.index',
            'active' => 'vendor.activity.*',
            'order' => 170,
        ]);
    }
}
