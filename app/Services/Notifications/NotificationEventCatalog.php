<?php

namespace App\Services\Notifications;

class NotificationEventCatalog
{
    /**
     * Allow-listed variable definitions and default template metadata for every system event.
     *
     * @return array<string, array{
     *   name: string,
     *   audiences: list<string>,
     *   channels: list<string>,
     *   variables: list<string>,
     *   email_subject: string,
     *   email_body: string,
     *   sms_body: string,
     * }>
     */
    public static function events(): array
    {
        return [
            'user_registered' => [
                'name' => 'User Registered',
                'audiences' => ['customer'],
                'channels' => ['mail', 'database'],
                'variables' => ['name', 'email', 'app_name', 'login_url'],
                'email_subject' => 'Welcome to {{ app_name }}, {{ name }}!',
                'email_body' => '<p>Hello {{ name }},</p><p>Thank you for registering with {{ app_name }} using {{ email }}.</p><p><a href="{{ login_url }}">Sign in to your account</a></p>',
                'sms_body' => 'Welcome to {{ app_name }}, {{ name }}! Your account is ready.',
            ],
            'otp' => [
                'name' => 'OTP Verification Code',
                'audiences' => ['customer', 'vendor'],
                'channels' => ['mail', 'sms'],
                'variables' => ['name', 'code', 'expires_minutes', 'purpose', 'app_name'],
                'email_subject' => 'Your {{ app_name }} verification code: {{ code }}',
                'email_body' => '<p>Hello {{ name }},</p><p>Your verification code for {{ purpose }} is <strong>{{ code }}</strong>. It expires in {{ expires_minutes }} minutes.</p>',
                'sms_body' => '{{ app_name }} verification code: {{ code }} (valid {{ expires_minutes }} mins).',
            ],
            'password_reset' => [
                'name' => 'Password Reset',
                'audiences' => ['customer', 'vendor', 'admin'],
                'channels' => ['mail'],
                'variables' => ['name', 'reset_url', 'expires_minutes', 'app_name'],
                'email_subject' => 'Reset your {{ app_name }} password',
                'email_body' => '<p>Hello {{ name }},</p><p>Click the link below to reset your password within {{ expires_minutes }} minutes:</p><p><a href="{{ reset_url }}">Reset Password</a></p>',
                'sms_body' => 'Reset your {{ app_name }} password using this link: {{ reset_url }}',
            ],
            'order_placed' => [
                'name' => 'Order Placed',
                'audiences' => ['customer', 'vendor', 'admin'],
                'channels' => ['mail', 'database'],
                'variables' => ['order_number', 'sub_order_number', 'customer_name', 'total', 'currency', 'status', 'order_url', 'vendor_name', 'app_name'],
                'email_subject' => 'Order {{ order_number }} placed on {{ app_name }}',
                'email_body' => '<p>Hello {{ customer_name }},</p><p>Order <strong>{{ order_number }}</strong> totaling {{ total }} {{ currency }} is currently <strong>{{ status }}</strong>.</p><p><a href="{{ order_url }}">View Order</a></p>',
                'sms_body' => '{{ app_name }}: Order {{ order_number }} ({{ total }} {{ currency }}) has been placed.',
            ],
            'order_status_changed' => [
                'name' => 'Order Status Changed',
                'audiences' => ['customer', 'vendor'],
                'channels' => ['mail', 'sms', 'database'],
                'variables' => ['order_number', 'sub_order_number', 'customer_name', 'old_status', 'new_status', 'note', 'order_url', 'app_name'],
                'email_subject' => 'Order {{ order_number }} updated to {{ new_status }}',
                'email_body' => '<p>Hello {{ customer_name }},</p><p>Your order <strong>{{ order_number }}</strong> changed from {{ old_status }} to <strong>{{ new_status }}</strong>.</p><p>Note: {{ note }}</p><p><a href="{{ order_url }}">Track Order</a></p>',
                'sms_body' => '{{ app_name }}: Order {{ order_number }} status is now {{ new_status }}.',
            ],
            'payment_received' => [
                'name' => 'Payment Received',
                'audiences' => ['customer', 'admin'],
                'channels' => ['mail', 'database'],
                'variables' => ['order_number', 'customer_name', 'amount', 'currency', 'gateway', 'reference', 'order_url', 'app_name'],
                'email_subject' => 'Payment received for order {{ order_number }}',
                'email_body' => '<p>Hello {{ customer_name }},</p><p>We received {{ amount }} {{ currency }} via {{ gateway }} (Ref: {{ reference }}) for order <strong>{{ order_number }}</strong>.</p>',
                'sms_body' => '{{ app_name }}: Payment of {{ amount }} {{ currency }} confirmed for order {{ order_number }}.',
            ],
            'vendor_registered' => [
                'name' => 'Vendor Registered',
                'audiences' => ['vendor', 'admin'],
                'channels' => ['mail', 'database'],
                'variables' => ['vendor_name', 'owner_name', 'email', 'vendor_url', 'app_name'],
                'email_subject' => 'New vendor registration: {{ vendor_name }}',
                'email_body' => '<p>Shop <strong>{{ vendor_name }}</strong> (Owner: {{ owner_name }}, {{ email }}) has registered on {{ app_name }}.</p>',
                'sms_body' => '{{ app_name }}: Vendor {{ vendor_name }} registered and is awaiting review.',
            ],
            'vendor_approved' => [
                'name' => 'Vendor Approved',
                'audiences' => ['vendor'],
                'channels' => ['mail', 'database'],
                'variables' => ['vendor_name', 'owner_name', 'vendor_url', 'app_name'],
                'email_subject' => 'Your shop {{ vendor_name }} is approved!',
                'email_body' => '<p>Congratulations {{ owner_name }},</p><p>Your shop <strong>{{ vendor_name }}</strong> is now live on {{ app_name }}.</p><p><a href="{{ vendor_url }}">Open Vendor Dashboard</a></p>',
                'sms_body' => 'Congrats! Your shop {{ vendor_name }} is approved on {{ app_name }}.',
            ],
            'vendor_rejected' => [
                'name' => 'Vendor Rejected',
                'audiences' => ['vendor'],
                'channels' => ['mail', 'database'],
                'variables' => ['vendor_name', 'owner_name', 'reason', 'app_name'],
                'email_subject' => 'Vendor application update for {{ vendor_name }}',
                'email_body' => '<p>Hello {{ owner_name }},</p><p>Your application for <strong>{{ vendor_name }}</strong> was rejected. Reason: {{ reason }}</p>',
                'sms_body' => '{{ app_name }}: Shop {{ vendor_name }} application was rejected. Reason: {{ reason }}',
            ],
            'product_approved' => [
                'name' => 'Product Approved',
                'audiences' => ['vendor'],
                'channels' => ['mail', 'database'],
                'variables' => ['product_name', 'vendor_name', 'product_url', 'app_name'],
                'email_subject' => 'Product approved: {{ product_name }}',
                'email_body' => '<p>Hello {{ vendor_name }},</p><p>Your product <strong>{{ product_name }}</strong> has been approved and published.</p>',
                'sms_body' => '{{ app_name }}: Product "{{ product_name }}" is approved.',
            ],
            'product_rejected' => [
                'name' => 'Product Rejected',
                'audiences' => ['vendor'],
                'channels' => ['mail', 'database'],
                'variables' => ['product_name', 'vendor_name', 'reason', 'app_name'],
                'email_subject' => 'Product rejected: {{ product_name }}',
                'email_body' => '<p>Hello {{ vendor_name }},</p><p>Your product <strong>{{ product_name }}</strong> was rejected. Reason: {{ reason }}</p>',
                'sms_body' => '{{ app_name }}: Product "{{ product_name }}" rejected. Reason: {{ reason }}',
            ],
            'withdrawal_requested' => [
                'name' => 'Withdrawal Requested',
                'audiences' => ['vendor', 'admin'],
                'channels' => ['mail', 'database'],
                'variables' => ['vendor_name', 'amount', 'currency', 'method', 'withdrawal_url', 'app_name'],
                'email_subject' => 'Withdrawal request from {{ vendor_name }} ({{ amount }} {{ currency }})',
                'email_body' => '<p>{{ vendor_name }} requested a withdrawal of <strong>{{ amount }} {{ currency }}</strong> via {{ method }}.</p>',
                'sms_body' => '{{ app_name }}: Withdrawal request {{ amount }} {{ currency }} submitted.',
            ],
            'withdrawal_processed' => [
                'name' => 'Withdrawal Processed',
                'audiences' => ['vendor'],
                'channels' => ['mail', 'sms', 'database'],
                'variables' => ['vendor_name', 'amount', 'currency', 'status', 'reference', 'note', 'app_name'],
                'email_subject' => 'Withdrawal {{ status }}: {{ amount }} {{ currency }}',
                'email_body' => '<p>Hello {{ vendor_name }},</p><p>Your withdrawal of <strong>{{ amount }} {{ currency }}</strong> is now <strong>{{ status }}</strong> (Ref: {{ reference }}). Note: {{ note }}</p>',
                'sms_body' => '{{ app_name }}: Withdrawal {{ amount }} {{ currency }} status: {{ status }}.',
            ],
            'refund_requested' => [
                'name' => 'Refund Requested',
                'audiences' => ['customer', 'vendor', 'admin'],
                'channels' => ['mail', 'database'],
                'variables' => ['refund_number', 'order_number', 'customer_name', 'amount', 'currency', 'reason', 'refund_url', 'app_name'],
                'email_subject' => 'Refund request {{ refund_number }} for order {{ order_number }}',
                'email_body' => '<p>Refund <strong>{{ refund_number }}</strong> for order {{ order_number }} ({{ amount }} {{ currency }}) was requested. Reason: {{ reason }}</p>',
                'sms_body' => '{{ app_name }}: Refund {{ refund_number }} requested for order {{ order_number }}.',
            ],
            'refund_processed' => [
                'name' => 'Refund Processed',
                'audiences' => ['customer', 'vendor'],
                'channels' => ['mail', 'sms', 'database'],
                'variables' => ['refund_number', 'order_number', 'customer_name', 'amount', 'currency', 'status', 'note', 'refund_url', 'app_name'],
                'email_subject' => 'Refund {{ refund_number }} updated to {{ status }}',
                'email_body' => '<p>Hello {{ customer_name }},</p><p>Your refund request <strong>{{ refund_number }}</strong> ({{ amount }} {{ currency }}) is now <strong>{{ status }}</strong>. Note: {{ note }}</p>',
                'sms_body' => '{{ app_name }}: Refund {{ refund_number }} is {{ status }}.',
            ],
            'ticket_replied' => [
                'name' => 'Support Ticket Replied',
                'audiences' => ['customer', 'vendor', 'admin'],
                'channels' => ['mail', 'database'],
                'variables' => ['ticket_number', 'subject', 'replier_name', 'message', 'ticket_url', 'app_name'],
                'email_subject' => 'New reply on ticket {{ ticket_number }}: {{ subject }}',
                'email_body' => '<p>{{ replier_name }} replied to ticket <strong>{{ ticket_number }}</strong>:</p><p>{{ message }}</p><p><a href="{{ ticket_url }}">View Ticket</a></p>',
                'sms_body' => '{{ app_name }}: New reply on ticket {{ ticket_number }} from {{ replier_name }}.',
            ],
            'low_stock' => [
                'name' => 'Low Stock Alert',
                'audiences' => ['vendor', 'admin'],
                'channels' => ['mail', 'database'],
                'variables' => ['product_name', 'sku', 'stock_qty', 'vendor_name', 'product_url', 'app_name'],
                'email_subject' => 'Low stock alert: {{ product_name }} ({{ stock_qty }} left)',
                'email_body' => '<p>Product <strong>{{ product_name }}</strong> (SKU: {{ sku }}) has only <strong>{{ stock_qty }}</strong> units remaining.</p>',
                'sms_body' => '{{ app_name }}: Low stock for {{ product_name }} ({{ stock_qty }} left).',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allowedVariablesFor(string $event): array
    {
        return self::events()[$event]['variables'] ?? [];
    }
}
