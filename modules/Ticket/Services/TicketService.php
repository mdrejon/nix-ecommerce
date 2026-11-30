<?php

namespace Modules\Ticket\Services;

use App\Enums\NotificationAudience;
use App\Enums\TicketChannel;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\MediaManager\Services\MediaService;
use Modules\Ticket\Models\Ticket;
use Modules\Ticket\Models\TicketPriority;
use Modules\Ticket\Models\TicketReply;
use Modules\Ticket\Models\TicketStatus;

class TicketService
{
    public function __construct(
        protected NotificationDispatcher $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $attachments
     */
    public function create(User $creator, array $data, array $attachments = []): Ticket
    {
        return DB::transaction(function () use ($creator, $data, $attachments): Ticket {
            $statusId = $data['ticket_status_id'] ?? null;
            if (! $statusId) {
                $statusId = TicketStatus::query()
                    ->orderByDesc('is_default')
                    ->orderBy('sort_order')
                    ->value('id');

                if (! $statusId) {
                    $statusId = TicketStatus::query()->create([
                        'name' => 'Open',
                        'color' => 'primary',
                        'is_default' => true,
                        'is_closed' => false,
                        'sort_order' => 10,
                    ])->id;
                }
            }

            $priorityId = $data['ticket_priority_id']
                ?? TicketPriority::query()->orderBy('sort_order')->value('id');

            $receiverType = null;
            $receiverId = null;
            if (! empty($data['vendor_id'])) {
                $receiverType = 'vendor';
                $receiverId = (int) $data['vendor_id'];
            }

            $relatedType = null;
            $relatedId = null;
            if (! empty($data['order_id'])) {
                $relatedType = (new Order)->getMorphClass();
                $relatedId = (int) $data['order_id'];
            } elseif (! empty($data['product_id'])) {
                $relatedType = (new Product)->getMorphClass();
                $relatedId = (int) $data['product_id'];
            }

            $ticket = Ticket::query()->create([
                'number' => 'TKT-'.strtoupper(Str::random(10)),
                'user_id' => (int) ($data['user_id'] ?? $creator->id),
                'receiver_type' => $receiverType,
                'receiver_id' => $receiverId,
                'department_id' => $data['department_id'] ?? null,
                'ticket_status_id' => $statusId,
                'ticket_priority_id' => $priorityId,
                'assigned_to' => $data['assigned_to'] ?? null,
                'subject' => (string) $data['subject'],
                'related_type' => $relatedType,
                'related_id' => $relatedId,
                'channel' => $data['channel'] ?? TicketChannel::Ticket,
                'last_reply_at' => now(),
            ]);

            if (! empty($data['message'])) {
                $reply = TicketReply::query()->create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $creator->id,
                    'message' => (string) $data['message'],
                    'is_internal' => false,
                ]);

                $this->attachFiles($reply, $attachments, $creator);
            }

            return $ticket->fresh(['status', 'priority', 'department', 'user', 'receiver']);
        });
    }

    /**
     * @param  array<int, UploadedFile>  $attachments
     */
    public function addReply(
        Ticket $ticket,
        User $sender,
        string $message,
        bool $isInternal = false,
        array $attachments = [],
    ): TicketReply {
        $reply = DB::transaction(function () use ($ticket, $sender, $message, $isInternal, $attachments): TicketReply {
            $reply = TicketReply::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $sender->id,
                'message' => $message,
                'is_internal' => $isInternal,
            ]);

            $this->attachFiles($reply, $attachments, $sender);

            if (! $isInternal) {
                $ticket->forceFill([
                    'last_reply_at' => now(),
                    'closed_at' => null,
                ])->save();
            }

            return $reply->fresh(['user', 'media']);
        });

        if (! $isInternal) {
            $this->dispatchReplyNotification($ticket, $reply, $sender);
        }

        return $reply;
    }

    public function close(Ticket $ticket): Ticket
    {
        $closedStatus = TicketStatus::query()
            ->where('is_closed', true)
            ->orderBy('sort_order')
            ->first();

        $ticket->forceFill([
            'ticket_status_id' => $closedStatus?->id ?? $ticket->ticket_status_id,
            'closed_at' => now(),
        ])->save();

        return $ticket->fresh(['status']);
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    protected function attachFiles(TicketReply $reply, array $files, User $uploader): void
    {
        if ($files === []) {
            return;
        }

        $mediaService = app(MediaService::class);
        $ids = [];
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $media = $mediaService->store($file, null, $uploader->id);
            $ids[] = $media->id;
        }

        if ($ids !== []) {
            $reply->attachMedia($ids, 'attachments');
        }
    }

    protected function dispatchReplyNotification(Ticket $ticket, TicketReply $reply, User $sender): void
    {
        $ticket->loadMissing(['user', 'receiver']);

        $data = [
            'ticket_number' => $ticket->number,
            'subject' => $ticket->subject,
            'replier_name' => $sender->name,
            'message' => Str::limit($reply->message, 200),
            'ticket_url' => route('account.tickets.show', $ticket->number),
        ];

        if ($ticket->user !== null && (int) $ticket->user->id !== (int) $sender->id) {
            $this->notifications->dispatch('ticket_replied', NotificationAudience::Customer, $ticket->user, $data);
        }

        if ($ticket->receiver_type === 'vendor' && $ticket->receiver instanceof Vendor) {
            $owner = $ticket->receiver->ownerUser();
            if ($owner !== null && (int) $owner->id !== (int) $sender->id) {
                $this->notifications->dispatch('ticket_replied', NotificationAudience::Vendor, $owner, [
                    ...$data,
                    'ticket_url' => route('vendor.tickets.show', $ticket->number),
                ]);
            }
        }

        if ($ticket->receiver_id === null && (int) $sender->id === (int) $ticket->user_id) {
            $this->notifications->dispatch('ticket_replied', NotificationAudience::Admin, $this->notifications->adminRecipients(), [
                ...$data,
                'ticket_url' => route('admin.tickets.show', $ticket->number),
            ]);
        }
    }
}
