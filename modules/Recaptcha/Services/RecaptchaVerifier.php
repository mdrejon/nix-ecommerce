<?php

namespace Modules\Recaptcha\Services;

use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Facades\Http;
use Throwable;

class RecaptchaVerifier
{
    public const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    /** @var list<string> */
    public const SUPPORTED_FORMS = [
        'login',
        'register',
        'seller_signup',
        'contact',
    ];

    public function __construct(protected SettingsRepository $settings) {}

    public function siteKey(): ?string
    {
        $key = trim((string) $this->settings->get('recaptcha.site_key', ''));

        return $key !== '' ? $key : null;
    }

    public function secretKey(): string
    {
        return trim((string) $this->settings->get('recaptcha.secret_key', ''));
    }

    public function scoreThreshold(): float
    {
        $threshold = (float) $this->settings->get('recaptcha.score_threshold', 0.5);

        return max(0.0, min(1.0, $threshold));
    }

    /**
     * @return list<string>
     */
    public function enabledForms(): array
    {
        $forms = $this->settings->get('recaptcha.enabled_forms', self::SUPPORTED_FORMS);
        if (! is_array($forms)) {
            return self::SUPPORTED_FORMS;
        }

        return array_values(array_intersect(self::SUPPORTED_FORMS, array_map('strval', $forms)));
    }

    public function isProtectedForm(string $formKey): bool
    {
        if (! (bool) $this->settings->get('recaptcha.enabled', true)) {
            return false;
        }

        if ($this->secretKey() === '') {
            return false;
        }

        return in_array($formKey, $this->enabledForms(), true);
    }

    /**
     * Verify a reCAPTCHA v3 token against Google's siteverify API.
     *
     * @return array{ok: bool, score: ?float, reason: ?string}
     */
    public function verify(?string $token, ?string $remoteIp = null): array
    {
        $cleanToken = trim((string) $token);
        if ($cleanToken === '') {
            return ['ok' => false, 'score' => null, 'reason' => 'missing_token'];
        }

        $secret = $this->secretKey();
        if ($secret === '') {
            return ['ok' => false, 'score' => null, 'reason' => 'missing_secret'];
        }

        try {
            $payload = [
                'secret' => $secret,
                'response' => $cleanToken,
            ];

            if ($remoteIp !== null && $remoteIp !== '') {
                $payload['remoteip'] = $remoteIp;
            }

            $response = Http::asForm()
                ->timeout(5)
                ->post(self::VERIFY_URL, $payload);

            if (! $response->successful()) {
                return ['ok' => false, 'score' => null, 'reason' => 'http_error'];
            }

            $data = $response->json();
            if (! is_array($data) || ! ($data['success'] ?? false)) {
                return ['ok' => false, 'score' => null, 'reason' => 'verification_failed'];
            }

            $score = isset($data['score']) ? (float) $data['score'] : null;
            if ($score !== null && $score < $this->scoreThreshold()) {
                return ['ok' => false, 'score' => $score, 'reason' => 'low_score'];
            }

            return ['ok' => true, 'score' => $score, 'reason' => null];
        } catch (Throwable) {
            return ['ok' => false, 'score' => null, 'reason' => 'request_exception'];
        }
    }
}
