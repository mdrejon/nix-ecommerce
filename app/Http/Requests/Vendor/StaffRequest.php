<?php

namespace App\Http\Requests\Vendor;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        return $this->isMethod('POST')
            ? $user->can('vendor.staff.create')
            : $user->can('vendor.staff.edit');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($this->allowedVendorPermissions())],
        ];
    }

    /**
     * @return list<string>
     */
    protected function allowedVendorPermissions(): array
    {
        return array_values(array_filter(
            Permissions::all(),
            fn (string $perm): bool => str_starts_with($perm, 'vendor.'),
        ));
    }
}
