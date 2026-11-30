<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Customers\CustomerRequest;
use App\Http\Resources\Customers\CustomerResource;
use App\Models\User;
use App\Models\VendorCustomer;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('vendor.customers.view'), 403);

        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        $query = User::query()
            ->join('vendor_customers', 'vendor_customers.user_id', '=', 'users.id')
            ->where('vendor_customers.vendor_id', $vendor->id)
            ->select('users.*', 'vendor_customers.created_by_vendor', 'vendor_customers.first_order_at');

        $customers = TableQuery::for($query, $request)
            ->search(['name', 'email', 'phone'])
            ->sortable(['id', 'name', 'email', 'created_at'], 'created_at', 'desc')
            ->paginate();

        return Inertia::render('Vendor/Customers/Index', [
            'items' => CustomerResource::collection($customers),
            'filters' => $request->only(['search']),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('vendor.customers.create'), 403);

        return Inertia::render('Vendor/Customers/Form', [
            'item' => null,
        ]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        $data = $request->validated();

        $customer = DB::transaction(function () use ($vendor, $data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make((string) ($data['password'] ?? Str::random(16))),
                'status' => UserStatus::Active,
            ]);

            $user->assignRole('customer');

            VendorCustomer::query()->create([
                'vendor_id' => $vendor->id,
                'user_id' => $user->id,
                'created_by_vendor' => true,
            ]);

            return $user;
        });

        return redirect()
            ->route('vendor.customers.edit', $customer)
            ->with('success', 'Customer created.');
    }

    public function edit(Request $request, User $customer): Response
    {
        abort_unless($request->user()?->can('vendor.customers.edit'), 403);

        $this->ensureVendorEditable($request, $customer);

        return Inertia::render('Vendor/Customers/Form', [
            'item' => new CustomerResource($customer),
        ]);
    }

    public function update(CustomerRequest $request, User $customer): RedirectResponse
    {
        $this->ensureVendorEditable($request, $customer);

        $data = $request->validated();
        $customer->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);

        return back()->with('success', 'Customer updated.');
    }

    protected function ensureVendorEditable(Request $request, User $customer): void
    {
        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        $link = VendorCustomer::query()
            ->where('vendor_id', $vendor->id)
            ->where('user_id', $customer->id)
            ->first();

        abort_if($link === null || ! $link->created_by_vendor, 403);
    }
}
