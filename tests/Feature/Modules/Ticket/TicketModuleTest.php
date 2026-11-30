<?php

namespace Tests\Feature\Modules\Ticket;

use App\Enums\TicketChannel;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\TemplatedNotification;
use Database\Seeders\NotificationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Ticket\Database\Seeders\TicketSeeder;
use Modules\Ticket\Models\Ticket;
use Modules\Ticket\Models\TicketDepartment;
use Modules\Ticket\Models\TicketPriority;
use Tests\TestCase;

class TicketModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUserA;

    protected User $vendorUserB;

    protected User $customerA;

    protected User $customerB;

    protected Vendor $vendorA;

    protected Vendor $vendorB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            NotificationSeeder::class,
            TicketSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->vendorUserA = User::factory()->create();
        $this->vendorUserA->assignRole('vendor');

        $this->vendorUserB = User::factory()->create();
        $this->vendorUserB->assignRole('vendor');

        $this->customerA = User::factory()->create();
        $this->customerA->assignRole('customer');

        $this->customerB = User::factory()->create();
        $this->customerB->assignRole('customer');

        $this->vendorA = Vendor::query()->create([
            'name' => 'Vendor One',
            'slug' => 'vendor-one',
            'email' => 'v1@example.com',
            'status' => 'active',
        ]);
        $this->vendorA->users()->attach($this->vendorUserA->id, ['role' => 'owner']);

        $this->vendorB = Vendor::query()->create([
            'name' => 'Vendor Two',
            'slug' => 'vendor-two',
            'email' => 'v2@example.com',
            'status' => 'active',
        ]);
        $this->vendorB->users()->attach($this->vendorUserB->id, ['role' => 'owner']);
    }

    public function test_visibility_internal_notes_hiding_and_reply_notifications(): void
    {
        Notification::fake();

        $department = TicketDepartment::query()->firstOrFail();
        $priority = TicketPriority::query()->firstOrFail();

        // Customer A opens ticket addressed to Vendor A
        $this->actingAs($this->customerA)
            ->post(route('account.tickets.store'), [
                'subject' => 'Damaged box received',
                'department_id' => $department->id,
                'ticket_priority_id' => $priority->id,
                'vendor_id' => $this->vendorA->id,
                'message' => 'Can we replace this item?',
            ])
            ->assertRedirect();

        $ticketA = Ticket::query()->firstOrFail();

        // Customer B cannot view/reply/close Customer A ticket
        $this->actingAs($this->customerB)->get(route('account.tickets.show', $ticketA->number))->assertForbidden();
        $this->actingAs($this->customerB)->post(route('account.tickets.reply', $ticketA->number), ['message' => 'Hijack'])->assertForbidden();

        // Vendor B cannot see or reply to ticket addressed to Vendor A
        $this->actingAs($this->vendorUserB)->get(route('vendor.tickets.show', $ticketA->number))->assertForbidden();

        // Vendor A CAN see and reply to Customer A's ticket
        $this->actingAs($this->vendorUserA)->get(route('vendor.tickets.show', $ticketA->number))->assertOk();
        $this->actingAs($this->vendorUserA)
            ->post(route('vendor.tickets.reply', $ticketA->number), ['message' => 'Yes, please send photos.'])
            ->assertRedirect();

        Notification::assertSentTo($this->customerA, TemplatedNotification::class, function (TemplatedNotification $n): bool {
            return $n->event === 'ticket_replied';
        });

        // Admin sees all tickets and adds an internal note + a public reply
        $this->actingAs($this->admin)->get(route('admin.tickets.show', $ticketA->number))->assertOk();
        $this->actingAs($this->admin)->post(route('admin.tickets.reply', $ticketA->number), [
            'message' => 'INTERNAL: check vendor SLA history',
            'is_internal' => true,
        ])->assertRedirect();

        // Internal note visible in Admin view, HIDDEN from Customer view and Vendor view
        $this->actingAs($this->admin)->get(route('admin.tickets.show', $ticketA->number))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('ticket.replies', 3));

        $this->actingAs($this->customerA)->get(route('account.tickets.show', $ticketA->number))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('ticket.replies', 2)
                ->where('ticket.replies', fn ($replies) => ! collect($replies)->contains('is_internal', true)));

        $this->actingAs($this->vendorUserA)->get(route('vendor.tickets.show', $ticketA->number))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('ticket.replies', 2));

        // Vendor creates a ticket addressed to Admin (own vendor-to-admin ticket visible to Vendor A & Admin, not Vendor B)
        $this->actingAs($this->vendorUserA)->post(route('vendor.tickets.store'), [
            'subject' => 'Payout question for Admin',
            'message' => 'When is next batch settled?',
        ])->assertRedirect();

        $vendorTicket = Ticket::query()->latest('id')->firstOrFail();
        $this->assertNull($vendorTicket->receiver_id);
        $this->actingAs($this->vendorUserA)->get(route('vendor.tickets.show', $vendorTicket->number))->assertOk();
        $this->actingAs($this->vendorUserB)->get(route('vendor.tickets.show', $vendorTicket->number))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.tickets.show', $vendorTicket->number))->assertOk();
    }

    public function test_storefront_chat_widget_creates_and_polls_open_chat_ticket(): void
    {
        $this->getJson(route('ajax.tickets.chat'))->assertUnauthorized();

        $this->actingAs($this->customerA)
            ->postJson(route('ajax.tickets.chat.store'), ['message' => 'Hi support!'])
            ->assertCreated()
            ->assertJsonPath('ticket.channel', TicketChannel::Chat->value)
            ->assertJsonCount(1, 'ticket.replies');

        $chatTicket = Ticket::query()->where('channel', TicketChannel::Chat->value)->firstOrFail();

        // Admin internal note stays hidden in chat widget polling
        $this->actingAs($this->admin)->post(route('admin.tickets.reply', $chatTicket->number), [
            'message' => 'Internal debug note',
            'is_internal' => true,
        ])->assertRedirect();

        $this->actingAs($this->customerA)
            ->getJson(route('ajax.tickets.chat'))
            ->assertOk()
            ->assertJsonPath('poll_interval_seconds', 15)
            ->assertJsonCount(1, 'ticket.replies');
    }
}
