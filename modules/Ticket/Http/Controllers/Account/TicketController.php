<?php

namespace Modules\Ticket\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Ticket\Http\Resources\TicketResource;
use Modules\Ticket\Models\Ticket;
use Modules\Ticket\Models\TicketDepartment;
use Modules\Ticket\Models\TicketPriority;
use Modules\Ticket\Services\TicketService;

class TicketController extends Controller
{
    public function __construct(protected TicketService $tickets) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $tickets = Ticket::query()
            ->where('user_id', $user->id)
            ->with(['department', 'status', 'priority'])
            ->latest('last_reply_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Ticket::Account/Tickets/Index', [
            'tickets' => TicketResource::collection($tickets),
            'departments' => TicketDepartment::query()->active()->get(['id', 'name']),
            'priorities' => TicketPriority::query()->orderBy('sort_order')->get(['id', 'name', 'color']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:ticket_departments,id'],
            'ticket_priority_id' => ['nullable', 'integer', 'exists:ticket_priorities,id'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'message' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:5120'],
        ]);

        if (! empty($validated['order_id'])) {
            $ownsOrder = Order::query()
                ->where('id', (int) $validated['order_id'])
                ->where('user_id', $user->id)
                ->exists();
            abort_unless($ownsOrder, 403);
        }

        $ticket = $this->tickets->create($user, $validated, $request->file('attachments', []));

        return redirect()->route('account.tickets.show', $ticket->number)
            ->with('success', __('Support ticket :number created.', ['number' => $ticket->number]));
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $user = $request->user();
        abort_unless($user !== null && (int) $ticket->user_id === (int) $user->id, 403);

        $ticket->load([
            'department',
            'status',
            'priority',
            'user',
            'assignee',
            'replies' => fn ($q) => $q->where('is_internal', false)->with('user')->orderBy('id'),
        ]);

        return Inertia::render('Ticket::Account/Tickets/Show', [
            'ticket' => TicketResource::make($ticket)->resolve($request),
        ]);
    }

    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && (int) $ticket->user_id === (int) $user->id, 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:5120'],
        ]);

        $this->tickets->addReply($ticket, $user, $validated['message'], false, $request->file('attachments', []));

        return back()->with('success', __('Reply sent.'));
    }

    public function close(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && (int) $ticket->user_id === (int) $user->id, 403);

        $this->tickets->close($ticket);

        return back()->with('success', __('Ticket closed.'));
    }
}
