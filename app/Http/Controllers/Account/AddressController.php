<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreAddressRequest;
use App\Http\Resources\Account\AddressResource;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;

class AddressController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $addresses = Address::query()
            ->where('user_id', $user->id)
            ->with(['country:id,name', 'state:id,name', 'city:id,name'])
            ->latest('id')
            ->get();

        $countries = Country::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'iso2', 'phone_code']);

        return Inertia::render('Storefront/Account/Addresses/Index', [
            'addresses' => AddressResource::collection($addresses)->resolve($request),
            'countries' => $countries,
        ]);
    }

    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            if (! empty($validated['is_default_shipping'])) {
                Address::query()->where('user_id', $user->id)->update(['is_default_shipping' => false]);
            }
            if (! empty($validated['is_default_billing'])) {
                Address::query()->where('user_id', $user->id)->update(['is_default_billing' => false]);
            }

            Address::query()->create([
                ...$validated,
                'user_id' => $user->id,
                'is_default_shipping' => (bool) ($validated['is_default_shipping'] ?? false),
                'is_default_billing' => (bool) ($validated['is_default_billing'] ?? false),
            ]);
        });

        return back()->with('success', __('Address saved successfully.'));
    }

    public function update(StoreAddressRequest $request, Address $address): RedirectResponse
    {
        $user = $request->user();
        abort_unless((int) $address->user_id === (int) $user->id, 403);

        $validated = $request->validated();

        DB::transaction(function () use ($user, $address, $validated): void {
            if (! empty($validated['is_default_shipping'])) {
                Address::query()
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $address->id)
                    ->update(['is_default_shipping' => false]);
            }
            if (! empty($validated['is_default_billing'])) {
                Address::query()
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $address->id)
                    ->update(['is_default_billing' => false]);
            }

            $address->update($validated);
        });

        return back()->with('success', __('Address updated successfully.'));
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && (int) $address->user_id === (int) $user->id, 403);

        $address->delete();

        return back()->with('success', __('Address deleted.'));
    }

    public function setDefault(Request $request, Address $address): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && (int) $address->user_id === (int) $user->id, 403);

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:shipping,billing,both'],
        ]);

        $type = $validated['type'];

        DB::transaction(function () use ($user, $address, $type): void {
            if (in_array($type, ['shipping', 'both'], true)) {
                Address::query()->where('user_id', $user->id)->update(['is_default_shipping' => false]);
                $address->forceFill(['is_default_shipping' => true])->save();
            }

            if (in_array($type, ['billing', 'both'], true)) {
                Address::query()->where('user_id', $user->id)->update(['is_default_billing' => false]);
                $address->forceFill(['is_default_billing' => true])->save();
            }
        });

        return back()->with('success', __('Default address updated.'));
    }
}
