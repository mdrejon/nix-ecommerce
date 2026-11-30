<?php

namespace Modules\Ticket\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'subject' => $this->subject,
            'channel' => $this->channel?->value ?? 'ticket',
            'user_id' => $this->user_id,
            'receiver_type' => $this->receiver_type,
            'receiver_id' => $this->receiver_id,
            'assigned_to' => $this->assigned_to,
            'last_reply_at' => $this->last_reply_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ] : null),
            'assignee' => $this->whenLoaded('assignee', fn () => $this->assignee ? [
                'id' => $this->assignee->id,
                'name' => $this->assignee->name,
            ] : null),
            'department' => $this->whenLoaded('department', fn () => $this->department ? [
                'id' => $this->department->id,
                'name' => $this->department->name,
            ] : null),
            'status' => $this->whenLoaded('status', fn () => $this->status ? [
                'id' => $this->status->id,
                'name' => $this->status->name,
                'color' => $this->status->color,
                'is_closed' => (bool) $this->status->is_closed,
            ] : null),
            'priority' => $this->whenLoaded('priority', fn () => $this->priority ? [
                'id' => $this->priority->id,
                'name' => $this->priority->name,
                'color' => $this->priority->color,
            ] : null),
            'replies' => $this->whenLoaded('replies', fn () => $this->replies->map(fn ($reply): array => [
                'id' => $reply->id,
                'user_id' => $reply->user_id,
                'sender_name' => $reply->relationLoaded('user') ? $reply->user?->name : null,
                'message' => $reply->message,
                'is_internal' => (bool) $reply->is_internal,
                'read_at' => $reply->read_at?->toIso8601String(),
                'created_at' => $reply->created_at?->toIso8601String(),
            ])),
        ];
    }
}
