<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Captcha;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Voodflow\Vforms\Support\FormsLang;

/**
 * Server-side captcha verification (Turnstile / reCAPTCHA).
 *
 * Per-form: schema.settings.captcha { enabled, driver }
 * Secrets live in config('vforms.captcha.drivers.*') — never in schema.
 */
final class CaptchaVerifier
{
    public const DRIVER_NONE = 'none';

    public const DRIVER_TURNSTILE = 'turnstile';

    public const DRIVER_RECAPTCHA_V2 = 'recaptcha_v2';

    public const DRIVER_RECAPTCHA_V3 = 'recaptcha_v3';

    public const RESPONSE_FIELD = '_captcha_response';

    /**
     * @return array{ok: bool, message: string}
     */
    public function verify(?string $response, string $driver, ?string $remoteIp = null): array
    {
        $driver = strtolower(trim($driver));
        if ($driver === '' || $driver === self::DRIVER_NONE) {
            return ['ok' => true, 'message' => ''];
        }

        if (! (bool) config('vforms.captcha.enabled', true)) {
            return ['ok' => true, 'message' => ''];
        }

        $token = trim((string) $response);
        if ($token === '') {
            return [
                'ok' => false,
                'message' => FormsLang::get('validation.captcha_required', 'Please complete the captcha.'),
            ];
        }

        return match ($driver) {
            self::DRIVER_TURNSTILE => $this->verifyTurnstile($token, $remoteIp),
            self::DRIVER_RECAPTCHA_V2, self::DRIVER_RECAPTCHA_V3 => $this->verifyRecaptcha($token, $driver, $remoteIp),
            default => [
                'ok' => false,
                'message' => FormsLang::get('validation.captcha_invalid', 'Captcha verification failed.'),
            ],
        };
    }

    /**
     * Public widget config for runtime / schema (no secrets).
     *
     * @param  array<string, mixed>  $settings
     * @return array{enabled: bool, driver: string, site_key: string}|null
     */
    public function publicConfig(array $settings): ?array
    {
        $captcha = is_array($settings['captcha'] ?? null) ? $settings['captcha'] : [];
        if (! ($captcha['enabled'] ?? false)) {
            return null;
        }

        $driver = strtolower(trim((string) ($captcha['driver'] ?? self::DRIVER_NONE)));
        if ($driver === '' || $driver === self::DRIVER_NONE) {
            return null;
        }

        $siteKey = (string) config('vforms.captcha.drivers.' . $driver . '.site_key', '');
        if ($siteKey === '') {
            return null;
        }

        return [
            'enabled' => true,
            'driver' => $driver,
            'site_key' => $siteKey,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function driverOptions(): array
    {
        return [
            self::DRIVER_NONE => FormsLang::get('fields.captcha_driver_none', 'None'),
            self::DRIVER_TURNSTILE => 'Cloudflare Turnstile',
            self::DRIVER_RECAPTCHA_V2 => 'Google reCAPTCHA v2',
            self::DRIVER_RECAPTCHA_V3 => 'Google reCAPTCHA v3',
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function verifyTurnstile(string $token, ?string $remoteIp): array
    {
        $secret = (string) config('vforms.captcha.drivers.turnstile.secret_key', '');
        if ($secret === '') {
            Log::warning('vforms: turnstile enabled but secret_key missing');

            return [
                'ok' => false,
                'message' => FormsLang::get('validation.captcha_misconfigured', 'Captcha is not configured.'),
            ];
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->connectTimeout(4)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $remoteIp,
                ]));

            $ok = (bool) $response->json('success');

            return $ok
                ? ['ok' => true, 'message' => '']
                : [
                    'ok' => false,
                    'message' => FormsLang::get('validation.captcha_invalid', 'Captcha verification failed.'),
                ];
        } catch (\Throwable $e) {
            Log::warning('vforms: turnstile verify failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'message' => FormsLang::get('validation.captcha_invalid', 'Captcha verification failed.'),
            ];
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function verifyRecaptcha(string $token, string $driver, ?string $remoteIp): array
    {
        $secret = (string) config('vforms.captcha.drivers.' . $driver . '.secret_key', '');
        if ($secret === '') {
            Log::warning('vforms: recaptcha enabled but secret_key missing', ['driver' => $driver]);

            return [
                'ok' => false,
                'message' => FormsLang::get('validation.captcha_misconfigured', 'Captcha is not configured.'),
            ];
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->connectTimeout(4)
                ->post('https://www.google.com/recaptcha/api/siteverify', array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $remoteIp,
                ]));

            $ok = (bool) $response->json('success');
            if ($ok && $driver === self::DRIVER_RECAPTCHA_V3) {
                $score = (float) $response->json('score', 0);
                $min = (float) config('vforms.captcha.drivers.recaptcha_v3.min_score', 0.5);
                $ok = $score >= $min;
            }

            return $ok
                ? ['ok' => true, 'message' => '']
                : [
                    'ok' => false,
                    'message' => FormsLang::get('validation.captcha_invalid', 'Captcha verification failed.'),
                ];
        } catch (\Throwable $e) {
            Log::warning('vforms: recaptcha verify failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'message' => FormsLang::get('validation.captcha_invalid', 'Captcha verification failed.'),
            ];
        }
    }
}
