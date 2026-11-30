<?php

namespace Modules\Recaptcha\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Recaptcha\Services\RecaptchaVerifier;

class RecaptchaSettingsController extends Controller
{
    public function __construct(
        protected SettingsRepository $settings,
        protected RecaptchaVerifier $verifier,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Modules/Recaptcha/Admin/Settings', [
            'settings' => [
                'enabled' => (bool) $this->settings->get('recaptcha.enabled', true),
                'site_key' => $this->verifier->siteKey() ?? '',
                'has_secret_key' => $this->verifier->secretKey() !== '',
                'score_threshold' => $this->verifier->scoreThreshold(),
                'enabled_forms' => $this->verifier->enabledForms(),
            ],
            'supported_forms' => RecaptchaVerifier::SUPPORTED_FORMS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'site_key' => ['nullable', 'string', 'max:255'],
            'secret_key' => ['nullable', 'string', 'max:255'],
            'score_threshold' => ['required', 'numeric', 'min:0', 'max:1'],
            'enabled_forms' => ['nullable', 'array'],
            'enabled_forms.*' => ['string', Rule::in(RecaptchaVerifier::SUPPORTED_FORMS)],
        ]);

        if (array_key_exists('enabled', $validated)) {
            $this->settings->set('recaptcha.enabled', (bool) $validated['enabled']);
        }

        if (array_key_exists('site_key', $validated)) {
            $this->settings->set('recaptcha.site_key', trim((string) $validated['site_key']));
        }

        if (array_key_exists('secret_key', $validated) && trim((string) $validated['secret_key']) !== '') {
            $this->settings->set(
                'recaptcha.secret_key',
                trim((string) $validated['secret_key']),
                encrypt: true,
            );
        }

        $this->settings->set('recaptcha.score_threshold', round((float) $validated['score_threshold'], 2));
        $this->settings->set('recaptcha.enabled_forms', array_values($validated['enabled_forms'] ?? []));

        return back()->with('success', __('reCAPTCHA settings saved.'));
    }
}
