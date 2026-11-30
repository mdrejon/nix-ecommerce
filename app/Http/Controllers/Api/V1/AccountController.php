<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreAddressRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Http\Resources\Account\AddressResource;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load('avatar:id,disk,directory,filename');

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'gender' => $user->gender?->value,
                'birthday' => $user->birthday?->format('Y-m-d'),
                'avatar_url' => $user->avatar?->url,
                'email_verified' => $user->email_verified_at !== null,
                'phone_verified' => $user->phone_verified_at !== null,
            ],
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->forceFill([
            'name' => $validated['name'],
            'gender' => $validated['gender'] ?? null,
            'birthday' => $validated['birthday'] ?? null,
        ])->save();

        return $this->profile($request);
    }

    public function addresses(Request $request): AnonymousResourceCollection
    {
        $addresses = Address::query()
            ->where('user_id', $request->user()->id)
            ->with(['country:id,name', 'state:id,name', 'city:id,name'])
            ->latest('id')
            ->get();

        return AddressResource::collection($addresses);
    }

    public function storeAddress(StoreAddressRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $address = DB::transaction(function () use ($user, $validated): Address {
            if (! empty($validated['is_default_shipping'])) {
                Address::query()->where('user_id', $user->id)->update(['is_default_shipping' => false]);
            }
            if (! empty($validated['is_default_billing'])) {
                Address::query()->where('user_id', $user->id)->update(['is_default_billing' => false]);
            }

            return Address::query()->create([
                ...$validated,
                'user_id' => $user->id,
                'is_default_shipping' => (bool) ($validated['is_default_shipping'] ?? false),
                'is_default_billing' => (bool) ($validated['is_default_billing'] ?? false),
            ]);
        });

        $address->load(['country:id,name', 'state:id,name', 'city:id,name']);

        return response()->json([
            'data' => (new AddressResource($address))->resolve($request),
        ], 201);
    }

    public function updateAddress(StoreAddressRequest $request, Address $address): AddressResource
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

        $address->load(['country:id,name', 'state:id,name', 'city:id,name']);

        return new AddressResource($address);
    }

    public function destroyAddress(Request $request, Address $address): JsonResponse
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 403);

        $address->delete();

        return response()->json([
            'message' => __('Address deleted.'),
        ]);
    }
}
