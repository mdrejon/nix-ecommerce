<?php

namespace Modules\Ticket\Http\Controllers\Storefront;

use App\Enums\TicketChannel;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Ticket\Http\Resources\TicketResource;
use Modules\Ticket\Models\Ticket;
use Modules\Ticket\Services\TicketService;

class ChatController extends Controller
{
    public function __construct(protected TicketService $tickets) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $ticket = Ticket::query()
            ->where('user_id', $user->id)
            ->where('channel', TicketChannel::Chat->value)
            ->whereNull('closed_at')
            ->with([
                'status',
                'replies' => fn ($q) => $q->where('is_internal', false)->with('user')->orderBy('id'),
            ])
            ->latest('id')
            ->first();

        return response()->json([
            'ticket' => $ticket ? TicketResource::make($ticket)->resolve($request) : null,
            'poll_interval_seconds' => 15,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
        ]);

        $ticket = Ticket::query()
            ->where('user_id', $user->id)
            ->where('channel', TicketChannel::Chat->value)
            ->whereNull('closed_at')
            ->latest('id')
            ->first();

        if ($ticket === null) {
            $ticket = $this->tickets->create($user, [
                'subject' => __('Live Chat Support'),
                'channel' => TicketChannel::Chat,
                'vendor_id' => $validated['vendor_id'] ?? null,
                'message' => $validated['message'],
            ]);
        } else {
            $this->tickets->addReply($ticket, $user, $validated['message']);
        }

        $ticket->load([
            'status',
            'replies' => fn ($q) => $q->where('is_internal', false)->with('user')->orderBy('id'),
        ]);

        return response()->json([
            'ticket' => TicketResource::make($ticket)->resolve($request),
        ], 201);
    }
}
