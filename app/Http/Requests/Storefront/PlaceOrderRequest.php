<?php

namespace App\Http\Requests\Storefront;

use App\Enums\PlaceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        $hasBillingId = $this->filled('billing_address_id');
        $sameAsBilling = $this->boolean('same_as_billing', true);
        $hasShippingId = $this->filled('shipping_address_id');

        return [
            'idempotency_key' => ['required', 'string', 'max:64'],
            'billing_address_id' => [
                'nullable',
                'integer',
                Rule::exists('addresses', 'id')->where(fn ($q) => $q->where('user_id', $user?->id ?? 0)),
            ],
            'billing' => [$hasBillingId ? 'nullable' : 'required', 'array'],
            'billing.first_name' => [$hasBillingId ? 'nullable' : 'required', 'string', 'max:100'],
            'billing.last_name' => ['nullable', 'string', 'max:100'],
            'billing.company_name' => ['nullable', 'string', 'max:150'],
            'billing.email' => ['nullable', 'email', 'max:191'],
            'billing.phone' => [$hasBillingId ? 'nullable' : 'required', 'string', 'max:30'],
            'billing.address_1' => [$hasBillingId ? 'nullable' : 'required', 'string', 'max:255'],
            'billing.address_2' => ['nullable', 'string', 'max:255'],
            'billing.country_id' => [$hasBillingId ? 'nullable' : 'required', 'integer', 'exists:countries,id'],
            'billing.state_id' => ['nullable', 'integer', 'exists:states,id'],
            'billing.city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'billing.city_name' => ['nullable', 'string', 'max:100'],
            'billing.zip' => ['nullable', 'string', 'max:20'],
            'billing.type_of_place' => ['nullable', Rule::enum(PlaceType::class)],

            'same_as_billing' => ['boolean'],
            'shipping_address_id' => [
                'nullable',
                'integer',
                Rule::exists('addresses', 'id')->where(fn ($q) => $q->where('user_id', $user?->id ?? 0)),
            ],
            'shipping' => [($sameAsBilling || $hasShippingId) ? 'nullable' : 'required', 'array'],
            'shipping.first_name' => [($sameAsBilling || $hasShippingId) ? 'nullable' : 'required', 'string', 'max:100'],
            'shipping.last_name' => ['nullable', 'string', 'max:100'],
            'shipping.company_name' => ['nullable', 'string', 'max:150'],
            'shipping.email' => ['nullable', 'email', 'max:191'],
            'shipping.phone' => [($sameAsBilling || $hasShippingId) ? 'nullable' : 'required', 'string', 'max:30'],
            'shipping.address_1' => [($sameAsBilling || $hasShippingId) ? 'nullable' : 'required', 'string', 'max:255'],
            'shipping.address_2' => ['nullable', 'string', 'max:255'],
            'shipping.country_id' => [($sameAsBilling || $hasShippingId) ? 'nullable' : 'required', 'integer', 'exists:countries,id'],
            'shipping.state_id' => ['nullable', 'integer', 'exists:states,id'],
            'shipping.city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'shipping.city_name' => ['nullable', 'string', 'max:100'],
            'shipping.zip' => ['nullable', 'string', 'max:20'],
            'shipping.type_of_place' => ['nullable', Rule::enum(PlaceType::class)],

            'shipping_methods' => ['nullable', 'array'],
            'shipping_methods.*' => ['nullable', 'string', 'max:60'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
            'save_address' => ['boolean'],
        ];
    }
}
