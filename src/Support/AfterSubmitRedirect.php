<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Resolve after-submit redirect / thank-you targets from form settings.
 */
final class AfterSubmitRedirect
{
    /**
     * Absolute http(s) URL or same-origin path starting with /.
     */
    public static function urlFromSettings(array $settings): ?string
    {
        $strategy = strtolower(trim((string) ($settings['after_submit'] ?? '')));
        if ($strategy !== FormComposableArchitecture::AFTER_SUBMIT_REDIRECT) {
            return null;
        }

        $url = trim((string) ($settings['redirect_url'] ?? ''));
        if ($url === '') {
            $page = trim((string) ($settings['thank_you_page'] ?? ''));
            if ($page !== '') {
                $url = str_starts_with($page, '/') ? $page : '/' . $page;
            }
        }

        return self::sanitize($url);
    }

    public static function sanitize(string $url): ?string
    {
        if ($url === '' || str_contains($url, "\0") || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return null;
        }

        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '/')) {
            // Relative same-origin path — reject protocol-relative //.
            if (str_starts_with($url, '//')) {
                return null;
            }

            return mb_substr($url, 0, 2000);
        }

        if (! RuntimeSecurity::isSafeHttpUrl($url)) {
            return null;
        }

        return mb_substr($url, 0, 2000);
    }
}
