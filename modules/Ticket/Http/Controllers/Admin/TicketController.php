<?php

namespace Modules\Ticket\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Ticket\Http\Resources\TicketResource;
use Modules\Ticket\Models\Ticket;
use Modules\Ticket\Models\TicketDepartment;
use Modules\Ticket\Models\TicketPriority;
use Modules\Ticket\Models\TicketStatus;
use Modules\Ticket\Services\TicketService;

class TicketController extends Controller
{
    public function __construct(protected TicketService $tickets) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        $tickets = Ticket::query()
            ->with(['department', 'status', 'priority', 'user', 'assignee'])
            ->when($request->filled('status_id'), fn ($q) => $q->where('ticket_status_id', (int) $request->input('status_id')))
            ->when($request->filled('priority_id'), fn ($q) => $q->where('ticket_priority_id', (int) $request->input('priority_id')))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', (int) $request->input('department_id')))
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->string('channel')->toString()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($q) => $q->where('number', 'like', $term)->orWhere('subject', 'like', $term));
            })
            ->latest('last_reply_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Ticket::Admin/Tickets/Index', [
            'tickets' => TicketResource::collection($tickets),
            'statuses' => TicketStatus::query()->orderBy('sort_order')->get(),
            'priorities' => TicketPriority::query()->orderBy('sort_order')->get(),
            'departments' => TicketDepartment::query()->active()->get(),
            'filters' => $request->only(['status_id', 'priority_id', 'department_id', 'channel', 'search']),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        return Inertia::render('Ticket::Admin/Tickets/Create', [
            'statuses' => TicketStatus::query()->orderBy('sort_order')->get(),
            'priorities' => TicketPriority::query()->orderBy('sort_order')->get(),
            'departments' => TicketDepartment::query()->active()->get(),
            'staff' => User::query()->role(['super-admin', 'admin'])->get(['id', 'name', 'email']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin !== null && $admin->can('customers.view'), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:ticket_departments,id'],
            'ticket_status_id' => ['nullable', 'integer', 'exists:ticket_statuses,id'],
            'ticket_priority_id' => ['nullable', 'integer', 'exists:ticket_priorities,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $ticket = $this->tickets->create($admin, $validated);

        return redirect()->route('admin.tickets.show', $ticket->number)
            ->with('success', __('Ticket :number created.', ['number' => $ticket->number]));
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        $ticket->load(['department', 'status', 'priority', 'user', 'assignee', 'replies.user']);

        return Inertia::render('Ticket::Admin/Tickets/Show', [
            'ticket' => TicketResource::make($ticket)->resolve($request),
            'statuses' => TicketStatus::query()->orderBy('sort_order')->get(),
            'priorities' => TicketPriority::query()->orderBy('sort_order')->get(),
            'departments' => TicketDepartment::query()->active()->get(),
            'staff' => User::query()->role(['super-admin', 'admin'])->get(['id', 'name', 'email']),
        ]);
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($request->user()?->can('customers.edit'), 403);

        $validated = $request->validate([
            'ticket_status_id' => ['sometimes', 'integer', 'exists:ticket_statuses,id'],
            'ticket_priority_id' => ['nullable', 'integer', 'exists:ticket_priorities,id'],
            'department_id' => ['nullable', 'integer', 'exists:ticket_departments,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (isset($validated['ticket_status_id'])) {
            $status = TicketStatus::query()->find($validated['ticket_status_id']);
            $validated['closed_at'] = $status?->is_closed ? ($ticket->closed_at ?? now()) : null;
        }

        $ticket->update($validated);

        return back()->with('success', __('Ticket updated.'));
    }

    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin !== null && $admin->can('customers.edit'), 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
            'is_internal' => ['sometimes', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:5120'],
        ]);

        $this->tickets->addReply(
            ticket: $ticket,
            sender: $admin,
            message: $validated['message'],
            isInternal: (bool) ($validated['is_internal'] ?? false),
            attachments: $request->file('attachments', []),
        );

        return back()->with('success', __('Reply added.'));
    }

    public function close(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($request->user()?->can('customers.edit'), 403);

        $this->tickets->close($ticket);

        return back()->with('success', __('Ticket closed.'));
    }
}
