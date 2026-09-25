<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Voodflow\Vforms\Models\Form;

/**
 * Strict allowlist for iframe parents of public form pages.
 *
 * Empty list = same-origin framing only (CSP frame-ancestors 'self' + XFO SAMEORIGIN).
 * Wildcards (*, null, javascript:, data:) are always rejected.
 */
final class EmbedOriginAllowlist
{
    /**
     * Normalize a single origin to scheme://host[:port].
     * Returns null when the value is invalid or unsafe.
     */
    public static function normalize(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $value = trim($raw);
        if ($value === '') {
            return null;
        }

        $lower = Str::lower($value);
        if ($lower === '*' || $lower === 'null' || str_contains($lower, '*')) {
            return null;
        }

        if (str_contains($value, "\0") || str_contains($value, ' ')) {
            return null;
        }

        // Reject relative paths / opaque schemes before parse_url.
        if (preg_match('#^(javascript|data|vbscript|file|blob):#i', $value) === 1) {
            return null;
        }

        $parts = parse_url($value);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = Str::lower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = Str::lower((string) $parts['host']);
        if ($host === '' || $host === 'null' || str_contains($host, '*')) {
            return null;
        }

        $origin = $scheme . '://' . $host;
        if (isset($parts['port'])) {
            $origin .= ':' . (int) $parts['port'];
        }

        // Path/query/userinfo must not be part of an origin allowlist entry.
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['path']) || isset($parts['query']) || isset($parts['fragment'])) {
            // Allow trailing slash only: https://example.com/
            if (isset($parts['path']) && $parts['path'] !== '/' && $parts['path'] !== '') {
                return null;
            }
            if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
                return null;
            }
        }

        return $origin;
    }

    /**
     * @param  list<mixed>|mixed  $entries
     * @return list<string>
     */
    public static function normalizeList(mixed $entries): array
    {
        if (! is_array($entries)) {
            return [];
        }

        $out = [];
        foreach ($entries as $entry) {
            $normalized = self::normalize($entry);
            if ($normalized === null) {
                continue;
            }
            $out[$normalized] = $normalized;
            if (count($out) >= 50) {
                break;
            }
        }

        return array_values($out);
    }

    /**
     * Settings allowlist + enabled embed-token origins (token is required for /embed).
     *
     * @return list<string>
     */
    public static function fromForm(Form $form): array
    {
        $fromSettings = self::normalizeList($form->settings()['allowed_embed_origins'] ?? []);
        $fromTokens = [];

        $formId = $form->getKey();
        if (is_string($formId) || is_int($formId)) {
            try {
                $fromTokens = EmbedTokenGuard::enabledOriginsForForm($form);
            } catch (\Throwable) {
                $fromTokens = [];
            }
        }

        return self::normalizeList(array_merge($fromSettings, $fromTokens));
    }

    /**
     * CSP frame-ancestors source list (space-separated, without the directive name).
     *
     * @param  list<string>  $allowedOrigins
     */
    public static function frameAncestorsValue(array $allowedOrigins): string
    {
        $sources = ["'self'"];
        foreach (self::normalizeList($allowedOrigins) as $origin) {
            $sources[] = $origin;
        }

        return implode(' ', array_unique($sources));
    }

    /**
     * X-Frame-Options cannot express a multi-origin allowlist.
     * When allowlist is empty, SAMEORIGIN matches CSP 'self'.
     * When allowlist is non-empty, return null so only CSP is sent.
     *
     * @param  list<string>  $allowedOrigins
     */
    public static function xFrameOptions(array $allowedOrigins): ?string
    {
        return self::normalizeList($allowedOrigins) === [] ? 'SAMEORIGIN' : null;
    }

    /**
     * App origin from config (scheme + host + optional port).
     */
    public static function appOrigin(): ?string
    {
        return self::normalize((string) config('app.url', ''));
    }

    /**
     * Best-effort parent document origin (Referer preferred over Origin).
     */
    public static function detectParentOrigin(Request $request): ?string
    {
        $referer = $request->headers->get('Referer');
        if (is_string($referer) && $referer !== '') {
            $parts = parse_url($referer);
            if (is_array($parts) && ! empty($parts['scheme']) && ! empty($parts['host'])) {
                $candidate = $parts['scheme'] . '://' . $parts['host'];
                if (isset($parts['port'])) {
                    $candidate .= ':' . (int) $parts['port'];
                }

                return self::normalize($candidate);
            }
        }

        $origin = $request->headers->get('Origin');
        if (is_string($origin) && $origin !== '') {
            return self::normalize($origin);
        }

        return null;
    }

    /**
     * Whether a detected parent may frame this form.
     * Same-origin parents are always allowed; empty allowlist rejects all cross-site parents.
     *
     * @param  list<string>  $allowedOrigins
     */
    public static function parentIsAllowed(?string $parentOrigin, array $allowedOrigins, ?string $appOrigin = null): bool
    {
        if ($parentOrigin === null || $parentOrigin === '') {
            // No detectable parent — CSP frame-ancestors remains the primary clickjacking defense.
            return true;
        }

        $app = $appOrigin ?? self::appOrigin();
        if ($app !== null && hash_equals($app, $parentOrigin)) {
            return true;
        }

        $allowed = self::normalizeList($allowedOrigins);

        return in_array($parentOrigin, $allowed, true);
    }

    /**
     * Abort with 403 when a detectable cross-site parent is not allowlisted.
     *
     * @param  list<string>  $allowedOrigins
     */
    public static function assertParentAllowed(Request $request, array $allowedOrigins): void
    {
        $parent = self::detectParentOrigin($request);
        if (! self::parentIsAllowed($parent, $allowedOrigins)) {
            abort(403, 'Embedding origin is not allowlisted.');
        }
    }
}
