<?php

namespace Tests\Feature\Notifications;

use App\Enums\DeliveryStatus;
use App\Enums\NotificationAudience;
use App\Events\Orders\OrderPlaced;
use App\Models\EmailTemplate;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\SmsTemplate;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\TemplatedNotification;
use App\Services\Notifications\NotificationDispatcher;
use App\Services\Notifications\SmsManager;
use Database\Seeders\NotificationSeeder;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUser;

    protected User $customer;

    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
            NotificationSeeder::class,
        ]);

        $this->admin = User::factory()->create(['email' => 'admin@example.com']);
        $this->admin->assignRole('admin');

        $this->vendorUser = User::factory()->create(['email' => 'vendor@example.com', 'phone' => '+8801711111111']);
        $this->vendorUser->assignRole('vendor');

        $this->customer = User::factory()->create(['email' => 'buyer@example.com', 'phone' => '+8801811111111']);
        $this->customer->assignRole('customer');

        $this->vendor = Vendor::query()->create([
            'name' => 'Tech Hub',
            'slug' => 'tech-hub',
            'email' => 'shop@example.com',
            'status' => 'active',
        ]);
        $this->vendor->users()->attach($this->vendorUser->id, ['role' => 'owner']);
    }

    public function test_seeder_populates_templates_and_preview_escapes_html_variables(): void
    {
        $this->assertGreaterThanOrEqual(17, EmailTemplate::query()->count());
        $this->assertGreaterThanOrEqual(17, SmsTemplate::query()->count());

        $template = EmailTemplate::query()->where('slug', 'order_placed')->firstOrFail();

        $res = $this->actingAs($this->admin)->postJson(route('admin.email-templates.preview', $template), [
            'body' => '<p>Customer: {{ customer_name }} | Forbidden: {{ secret_token }} | {{ @php echo 1; @endphp }}</p>',
            'variables' => [
                'customer_name' => '<script>alert("xss")</script>',
                'secret_token' => 'SHOULD_NOT_APPEAR',
            ],
        ])->assertOk();

        $body = (string) $res->json('body');
        $this->assertStringNotContainsString('<script>', $body);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $body);
        $this->assertStringNotContainsString('SHOULD_NOT_APPEAR', $body);

        $this->actingAs($this->customer)
            ->get(route('admin.email-templates.index'))
            ->assertForbidden();
    }

    public function test_event_dispatches_notifications_per_notification_settings(): void
    {
        Notification::fake();

        $pendingStatus = OrderStatus::query()->where('slug', 'pending')->firstOrFail();
        $order = Order::query()->create([
            'number' => 'NIX-2026-00991',
            'user_id' => $this->customer->id,
            'customer_name' => 'Kazi',
            'customer_email' => 'buyer@example.com',
            'order_status_id' => $pendingStatus->id,
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'subtotal' => 100,
            'grand_total' => 100,
            'placed_at' => now(),
            'billing_address' => ['first_name' => 'Kazi'],
            'shipping_address' => ['first_name' => 'Kazi'],
        ]);

        SubOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $this->vendor->id,
            'number' => 'NIX-2026-00991-1',
            'order_status_id' => $pendingStatus->id,
            'subtotal' => 100,
            'grand_total' => 100,
            'placed_at' => now(),
        ]);

        NotificationSetting::query()
            ->where('event', 'order_placed')
            ->where('audience', 'admin')
            ->update(['is_active' => false]);

        event(new OrderPlaced($order));

        Notification::assertSentTo($this->customer, TemplatedNotification::class, function (TemplatedNotification $n): bool {
            return $n->event === 'order_placed'
                && in_array('mail', $n->via($this->customer), true)
                && in_array('database', $n->via($this->customer), true);
        });

        Notification::assertSentTo($this->vendorUser, TemplatedNotification::class, function (TemplatedNotification $n): bool {
            return $n->event === 'order_placed';
        });

        Notification::assertNotSentTo($this->admin, TemplatedNotification::class);
    }

    public function test_sms_config_encryption_multi_driver_dispatch_logs_and_panel_inbox(): void
    {
        Mail::fake();

        Http::fake([
            'https://api.twilio.com/2010-04-01/Accounts/AC_DEMO/Messages.json' => Http::response(['sid' => 'SM123'], 201),
            'https://smsplus.sslwireless.com/api/v3/send-sms' => Http::response(['status' => 'SUCCESS'], 200),
        ]);

        // Admin saves Twilio credentials & selects twilio as active driver
        $this->actingAs($this->admin)->put(route('admin.sms.configs.update'), [
            'default_driver' => 'twilio',
            'drivers' => [
                'twilio' => [
                    'account_sid' => 'AC_DEMO',
                    'auth_token' => 'secret_twilio_tok',
                    'twilio_number' => '+15550001111',
                ],
                'sslwireless' => [
                    'api_token' => 'ssl_tok_demo',
                    'sid' => 'SSL_SID',
                ],
            ],
        ])->assertRedirect();

        // Masked password on GET
        $this->actingAs($this->admin)->get(route('admin.sms.configs'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('default_driver', 'twilio')
                ->where('drivers.1.credentials.auth_token', '********'));

        // Re-submitting masked password preserves the real stored token
        $this->actingAs($this->admin)->put(route('admin.sms.configs.update'), [
            'default_driver' => 'twilio',
            'drivers' => [
                'twilio' => [
                    'account_sid' => 'AC_DEMO',
                    'auth_token' => '********',
                    'twilio_number' => '+15550001111',
                ],
            ],
        ])->assertRedirect();

        $this->assertSame('secret_twilio_tok', app(SmsManager::class)->credentialsFor('twilio')['auth_token']);

        // Send test SMS via Twilio and explicit sslwireless
        $this->actingAs($this->admin)->post(route('admin.sms.test'), [
            'phone' => '+8801712345678',
            'message' => 'Hello Twilio test',
        ])->assertSessionHas('success');

        $this->actingAs($this->admin)->post(route('admin.sms.test'), [
            'phone' => '+8801712345678',
            'message' => 'Hello SSL Wireless test',
            'driver' => 'sslwireless',
        ])->assertSessionHas('success');

        // Dispatch notification via mail + sms + database synchronously and verify NotificationLogs + database unread count
        app(NotificationDispatcher::class)->dispatch(
            'order_status_changed',
            NotificationAudience::Customer,
            $this->customer,
            [
                'order_number' => 'NIX-LOG-1',
                'customer_name' => 'Buyer <b>One</b>',
                'old_status' => 'Pending',
                'new_status' => 'Shipped',
                'order_url' => 'https://example.test/orders/1',
            ],
        );

        $this->assertDatabaseHas('notification_logs', [
            'channel' => 'mail',
            'recipient' => 'buyer@example.com',
            'event' => 'order_status_changed',
            'status' => DeliveryStatus::Sent->value,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'channel' => 'sms',
            'recipient' => '+8801811111111',
            'event' => 'order_status_changed',
            'status' => DeliveryStatus::Sent->value,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'channel' => 'database',
            'event' => 'order_status_changed',
            'status' => DeliveryStatus::Sent->value,
        ]);

        // Also dispatch database notification for vendor and test panel AJAX dropdown + mark-as-read
        $this->vendorUser->notifyNow(new TemplatedNotification('withdrawal_processed', ['database'], [
            'vendor_name' => 'Tech Hub',
            'amount' => '150.00',
            'currency' => 'USD',
            'status' => 'Paid',
            'reference' => 'TX-1',
        ]));

        $this->actingAs($this->vendorUser)
            ->getJson(route('vendor.ajax.notifications'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->actingAs($this->vendorUser)
            ->postJson(route('vendor.notifications.mark-as-read'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->actingAs($this->admin)->get(route('admin.notifications.logs'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.otp-logs.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.notifications.settings'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.sms.templates.index'))->assertOk();

        // Direct SmsChannel existence check
        $this->assertTrue(class_exists(SmsChannel::class));
        $this->assertSame(1, NotificationLog::query()->where('event', 'order_status_changed')->where('channel', 'sms')->count());
    }
}
