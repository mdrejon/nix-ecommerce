<?php

namespace Modules\Ticket\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $vendor = $user?->currentVendor();
        abort_unless($user !== null && $vendor !== null, 403);

        $memberIds = DB::table('vendor_user')
            ->where('vendor_id', $vendor->id)
            ->pluck('user_id')
            ->all();

        $tickets = Ticket::query()
            ->where(function ($query) use ($vendor, $memberIds): void {
                $query->where(fn ($q) => $q->where('receiver_type', 'vendor')->where('receiver_id', $vendor->id))
                    ->orWhere(fn ($q) => $q->whereNull('receiver_type')->whereIn('user_id', $memberIds));
            })
            ->with(['department', 'status', 'priority', 'user'])
            ->when($request->filled('status_id'), fn ($q) => $q->where('ticket_status_id', (int) $request->input('status_id')))
            ->latest('last_reply_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Ticket::Vendor/Tickets/Index', [
            'tickets' => TicketResource::collection($tickets),
            'filters' => $request->only(['status_id']),
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && $user->currentVendor() !== null, 403);

        return Inertia::render('Ticket::Vendor/Tickets/Create', [
            'departments' => TicketDepartment::query()->active()->get(['id', 'name']),
            'priorities' => TicketPriority::query()->orderBy('sort_order')->get(['id', 'name', 'color']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->currentVendor() !== null, 403);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:ticket_departments,id'],
            'ticket_priority_id' => ['nullable', 'integer', 'exists:ticket_priorities,id'],
            'message' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:5120'],
        ]);

        // Vendor-created ticket is addressed to Admin (receiver null)
        $ticket = $this->tickets->create($user, $validated, $request->file('attachments', []));

        return redirect()->route('vendor.tickets.show', $ticket->number)
            ->with('success', __('Ticket :number sent to support.', ['number' => $ticket->number]));
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $user = $request->user();
        abort_unless($user !== null && $this->canAccess($user, $ticket), 403);

        $ticket->load([
            'department',
            'status',
            'priority',
            'user',
            'assignee',
            'replies' => fn ($q) => $q->where('is_internal', false)->with('user')->orderBy('id'),
        ]);

        return Inertia::render('Ticket::Vendor/Tickets/Show', [
            'ticket' => TicketResource::make($ticket)->resolve($request),
        ]);
    }

    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $this->canAccess($user, $ticket), 403);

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
        abort_unless($user !== null && $this->canAccess($user, $ticket), 403);

        $this->tickets->close($ticket);

        return back()->with('success', __('Ticket closed.'));
    }

    protected function canAccess(User $user, Ticket $ticket): bool
    {
        $vendor = $user->currentVendor();
        if ($vendor === null) {
            return false;
        }

        if ($ticket->receiver_type === 'vendor' && (int) $ticket->receiver_id === (int) $vendor->id) {
            return true;
        }

        if ($ticket->receiver_type === null) {
            return DB::table('vendor_user')
                ->where('vendor_id', $vendor->id)
                ->where('user_id', $ticket->user_id)
                ->exists();
        }

        return false;
    }
}
