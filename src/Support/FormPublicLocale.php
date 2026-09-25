<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * Whitelist locale for public /view and /embed (?lang= / ?locale=).
 *
 * Only codes published by the host are accepted (no path traversal / invented locales).
 * Schema field labels stay as authored unless the form itself stores translations.
 */
final class FormPublicLocale
{
    private const CODE_PATTERN = '/^[a-z]{2}(?:[_-][A-Za-z0-9]{2,8})?$/';

    /**
     * @return array<string, string> code => label
     */
    public static function options(): array
    {
        foreach ([
            self::configGet('vforms.locales'),
            self::configGet('cosmolab.locales'),
            self::configGet('app.available_locales'),
            self::configGet('app.locales'),
        ] as $candidate) {
            $normalized = self::normalize($candidate);
            if ($normalized !== []) {
                return $normalized;
            }
        }

        return [
            'en' => 'English',
            'it' => 'Italiano',
        ];
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::options());
    }

    public static function default(): string
    {
        foreach ([
            self::configGet('vforms.default_locale'),
            self::configGet('cosmolab.default_locale'),
            self::configGet('app.locale'),
            self::configGet('app.fallback_locale'),
        ] as $candidate) {
            if (is_string($candidate) && self::isValid($candidate)) {
                return self::canonicalize($candidate);
            }
        }

        $codes = self::codes();

        return $codes[0] ?? 'en';
    }

    public static function isValid(string $locale): bool
    {
        $locale = self::canonicalize($locale);

        return $locale !== '' && in_array($locale, self::codes(), true);
    }

    /**
     * Sanitize a raw query value. Returns null when rejected (weird / unknown).
     */
    public static function sanitize(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $raw = trim($raw);
        if ($raw === '' || mb_strlen($raw) > 16) {
            return null;
        }

        // Reject path segments, null bytes, and anything outside locale shape.
        if (str_contains($raw, '/') || str_contains($raw, '\\') || str_contains($raw, "\0")) {
            return null;
        }

        $canonical = self::canonicalize($raw);
        if ($canonical === '' || preg_match(self::CODE_PATTERN, $canonical) !== 1) {
            return null;
        }

        return self::isValid($canonical) ? $canonical : null;
    }

    public static function fromRequest(Request $request): string
    {
        foreach (['lang', 'locale'] as $key) {
            $sanitized = self::sanitize($request->query($key));
            if ($sanitized !== null) {
                return $sanitized;
            }
        }

        return self::default();
    }

    /**
     * Apply whitelist locale for the current request (chrome + validation lang lines).
     */
    public static function apply(Request $request): string
    {
        $locale = self::fromRequest($request);
        App::setLocale($locale);
        $request->setLocale($locale);

        return $locale;
    }

    /**
     * @param  array{theme?: string, brand?: string, brand2?: string, lang?: string, locale?: string}  $appearance
     */
    public static function appendQuery(string $url, array $appearance = []): string
    {
        $raw = $appearance['lang'] ?? $appearance['locale'] ?? null;
        $locale = self::sanitize($raw);
        if ($locale === null || $locale === self::default()) {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . 'lang=' . rawurlencode($locale);
    }

    /**
     * Runtime chrome strings (Back / Continue / defaults) for the active locale.
     *
     * @return array{
     *     back: string,
     *     continue: string,
     *     submit: string,
     *     blocked: string,
     *     verified: string,
     *     verify_error: string,
     *     submit_another: string,
     *     submitted_on: string,
     *     form_locked: string
     * }
     */
    public static function uiStrings(): array
    {
        return [
            'back' => FormsLang::get('runtime.back', 'Back'),
            'continue' => FormsLang::get('runtime.continue', 'Continue'),
            'submit' => FormsLang::get('runtime.submit', 'Submit'),
            'blocked' => FormsLang::get('runtime.blocked', 'Blocked'),
            'verified' => FormsLang::get('runtime.verified', 'Verified.'),
            'verify_error' => FormsLang::get('runtime.verify_error', 'Could not verify this value.'),
            'submit_another' => FormsLang::get('runtime.submit_another', 'Submit Another Response'),
            'submitted_on' => FormsLang::get('runtime.submitted_on', 'Submitted on :date at :time'),
            'form_locked' => FormsLang::get('runtime.form_locked', 'This form is locked. You cannot submit again.'),
        ];
    }

    public static function canonicalize(string $locale): string
    {
        $locale = str_replace('-', '_', trim($locale));
        if ($locale === '') {
            return '';
        }

        $parts = explode('_', $locale, 2);
        $lang = strtolower($parts[0] ?? '');
        if ($lang === '') {
            return '';
        }

        if (! isset($parts[1]) || $parts[1] === '') {
            return $lang;
        }

        return $lang . '_' . strtoupper($parts[1]);
    }

    /**
     * @return array<string, string>
     */
    private static function normalize(mixed $configured): array
    {
        if (! is_array($configured) || $configured === []) {
            return [];
        }

        $locales = [];

        foreach ($configured as $code => $label) {
            if (is_int($code) && is_string($label)) {
                $canonical = self::canonicalize($label);
                if ($canonical !== '' && preg_match(self::CODE_PATTERN, $canonical) === 1) {
                    $locales[$canonical] = self::labelFor($canonical);
                }

                continue;
            }

            if (! is_string($code) || $code === '') {
                continue;
            }

            $canonical = self::canonicalize($code);
            if ($canonical === '' || preg_match(self::CODE_PATTERN, $canonical) !== 1) {
                continue;
            }

            $locales[$canonical] = is_string($label) && $label !== ''
                ? $label
                : self::labelFor($canonical);
        }

        return $locales;
    }

    private static function labelFor(string $locale): string
    {
        return match (strtolower(explode('_', $locale)[0] ?? $locale)) {
            'en' => 'English',
            'it' => 'Italiano',
            'de' => 'Deutsch',
            'fr' => 'Français',
            'es' => 'Español',
            default => strtoupper($locale),
        };
    }

    private static function configGet(string $key): mixed
    {
        if (! function_exists('config')) {
            return null;
        }

        try {
            return config($key);
        } catch (\Throwable) {
            return null;
        }
    }
}
