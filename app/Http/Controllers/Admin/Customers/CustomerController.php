<?php

namespace App\Http\Controllers\Admin\Customers;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Customers\CustomerRequest;
use App\Http\Resources\Customers\CustomerResource;
use App\Models\User;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        $orderStats = DB::table('orders')
            ->selectRaw('user_id, COUNT(*) as orders_count, COALESCE(SUM(grand_total), 0) as total_spent')
            ->whereNull('deleted_at')
            ->whereNotNull('user_id')
            ->groupBy('user_id');

        $query = User::query()
            ->role('customer')
            ->leftJoinSub($orderStats, 'order_stats', 'order_stats.user_id', '=', 'users.id')
            ->select('users.*')
            ->selectRaw('COALESCE(order_stats.orders_count, 0) as orders_count')
            ->selectRaw('COALESCE(order_stats.total_spent, 0) as total_spent');

        $customers = TableQuery::for($query, $request)
            ->search(['name', 'email', 'phone'])
            ->filters([
                'status' => 'status',
                'verified' => fn ($q, $value) => filter_var($value, FILTER_VALIDATE_BOOLEAN)
                    ? $q->where(fn ($sub) => $sub->whereNotNull('email_verified_at')->orWhereNotNull('phone_verified_at'))
                    : $q->whereNull('email_verified_at')->whereNull('phone_verified_at'),
                'date_from' => fn ($q, $value) => $q->whereDate('users.created_at', '>=', (string) $value),
                'date_to' => fn ($q, $value) => $q->whereDate('users.created_at', '<=', (string) $value),
            ])
            ->sortable(['id', 'name', 'email', 'status', 'created_at'], 'created_at', 'desc')
            ->paginate();

        return Inertia::render('Admin/Customers/Index', [
            'items' => CustomerResource::collection($customers),
            'filters' => $request->only(['search', 'filter']),
            'statuses' => UserStatus::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('customers.create'), 403);

        return Inertia::render('Admin/Customers/Form', [
            'item' => null,
            'statuses' => UserStatus::options(),
        ]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $customer = DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make((string) ($data['password'] ?? Str::random(16))),
                'status' => $data['status'] ?? UserStatus::Active->value,
            ]);

            $user->assignRole('customer');

            return $user;
        });

        return redirect()
            ->route('admin.customers.edit', $customer)
            ->with('success', 'Customer created.');
    }

    public function edit(Request $request, User $customer): Response
    {
        abort_unless($request->user()?->can('customers.edit'), 403);
        abort_unless($customer->hasRole('customer'), 404);

        return Inertia::render('Admin/Customers/Form', [
            'item' => new CustomerResource($customer),
            'statuses' => UserStatus::options(),
        ]);
    }

    public function update(CustomerRequest $request, User $customer): RedirectResponse
    {
        abort_unless($customer->hasRole('customer'), 404);

        $data = $request->validated();
        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'] ?? $customer->status?->value,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make((string) $data['password']);
        }

        $customer->update($payload);

        return back()->with('success', 'Customer updated.');
    }

    public function updateStatus(Request $request, User $customer): RedirectResponse
    {
        abort_unless($request->user()?->can('customers.edit'), 403);
        abort_unless($customer->hasRole('customer'), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(UserStatus::class)],
        ]);

        $customer->update(['status' => $validated['status']]);

        return back()->with('success', 'Customer status updated.');
    }

    public function destroy(Request $request, User $customer): RedirectResponse
    {
        abort_unless($request->user()?->can('customers.delete'), 403);
        abort_unless($customer->hasRole('customer'), 404);

        $customer->delete();

        return redirect()->route('admin.customers.index')->with('success', 'Customer deleted.');
    }
}
