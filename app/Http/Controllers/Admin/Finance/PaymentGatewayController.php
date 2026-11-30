<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use App\Models\Role;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentGatewayController extends Controller
{
    public function __construct(protected PaymentManager $payments) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view') || $request->user()?->can('finance.view'), 403);

        $configs = PaymentGateway::query()
            ->with('logo:id,disk,directory,filename')
            ->get()
            ->keyBy('code');

        $gateways = $this->payments->all()
            ->map(function ($driver, string $code) use ($configs): array {
                $cfg = $configs->get($code);
                $creds = is_array($cfg?->credentials) ? $cfg->credentials : [];
                $maskedCredentials = [];

                foreach ($driver->credentialFields() as $field) {
                    $key = (string) ($field['key'] ?? '');
                    if ($key === '') {
                        continue;
                    }

                    $value = $creds[$key] ?? '';
                    $maskedCredentials[$key] = ($field['type'] ?? 'text') === 'password' && $value !== ''
                        ? '********'
                        : $value;
                }

                return [
                    'code' => $code,
                    'name' => $cfg?->name ?? $driver->name(),
                    'module' => $cfg?->module ?? $this->payments->moduleOf($code),
                    'is_active' => (bool) ($cfg?->is_active ?? false),
                    'is_sandbox' => (bool) ($cfg?->is_sandbox ?? true),
                    'credentials' => $maskedCredentials,
                    'credential_fields' => $driver->credentialFields(),
                    'instructions' => $cfg?->instructions,
                    'logo_id' => $cfg?->logo_id,
                    'logo_url' => $cfg?->logo?->url,
                    'min_amount' => $cfg?->min_amount !== null ? (float) $cfg->min_amount : null,
                    'max_amount' => $cfg?->max_amount !== null ? (float) $cfg->max_amount : null,
                    'allowed_roles' => $cfg?->allowed_roles ?? [],
                    'sort_order' => (int) ($cfg?->sort_order ?? 0),
                ];
            })
            ->sortBy('sort_order')
            ->values()
            ->all();

        return Inertia::render('Admin/PaymentGateways/Index', [
            'gateways' => $gateways,
            'roles' => Role::query()->orderBy('name')->pluck('name')->values()->all(),
        ]);
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit') || $request->user()?->can('finance.edit'), 403);

        abort_unless($this->payments->has($code), 404);

        $driver = $this->payments->driver($code);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['boolean'],
            'is_sandbox' => ['boolean'],
            'credentials' => ['nullable', 'array'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'logo_id' => ['nullable', 'integer', 'exists:media,id'],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'max_amount' => ['nullable', 'numeric', 'min:0'],
            'allowed_roles' => ['nullable', 'array'],
            'allowed_roles.*' => ['string', 'max:50'],
            'sort_order' => ['integer', 'min:0'],
        ]);

        $existing = PaymentGateway::query()->where('code', $code)->first();
        $oldCreds = is_array($existing?->credentials) ? $existing->credentials : [];
        $incomingCreds = is_array($validated['credentials'] ?? null) ? $validated['credentials'] : [];

        $mergedCreds = $oldCreds;
        foreach ($driver->credentialFields() as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key === '') {
                continue;
            }

            if (array_key_exists($key, $incomingCreds)) {
                $val = $incomingCreds[$key];
                if (($field['type'] ?? 'text') === 'password' && ($val === '********' || $val === null || $val === '')) {
                    continue;
                }
                $mergedCreds[$key] = $val;
            }
        }

        PaymentGateway::query()->updateOrCreate(
            ['code' => $code],
            [
                'name' => $validated['name'],
                'module' => $existing?->module ?? $this->payments->moduleOf($code),
                'is_active' => (bool) ($validated['is_active'] ?? false),
                'is_sandbox' => (bool) ($validated['is_sandbox'] ?? true),
                'credentials' => $mergedCreds,
                'instructions' => $validated['instructions'] ?? null,
                'logo_id' => $validated['logo_id'] ?? null,
                'min_amount' => $validated['min_amount'] ?? null,
                'max_amount' => $validated['max_amount'] ?? null,
                'allowed_roles' => array_values($validated['allowed_roles'] ?? []),
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
            ]
        );

        return back()->with('success', __('Payment gateway updated successfully.'));
    }
}
