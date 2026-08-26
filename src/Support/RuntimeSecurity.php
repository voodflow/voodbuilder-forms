<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Voodflow\Vforms\Support\Captcha\CaptchaVerifier;

/**
 * Shared hardening helpers for public + admin form runtimes.
 */
final class RuntimeSecurity
{
    /**
     * Strip control keys and oversized blobs from inbound payloads.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function sanitizeInput(array $input, int $maxKeys = 100, int $maxString = 10000): array
    {
        unset($input['_token'], $input['_method'], $input['_resolved'], $input['resolved']);

        if (count($input) > $maxKeys) {
            $input = array_slice($input, 0, $maxKeys, true);
        }

        foreach ($input as $key => $value) {
            if (! is_string($key) || ! preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $key)) {
                unset($input[$key]);

                continue;
            }

            if (is_string($value) && mb_strlen($value) > $maxString) {
                $input[$key] = mb_substr($value, 0, $maxString);
            } elseif (is_array($value)) {
                if (! array_is_list($value)) {
                    unset($input[$key]);

                    continue;
                }

                // Repeater rows: list of assoc arrays with scalar values only.
                if ($value !== [] && is_array($value[0] ?? null)) {
                    $rows = [];
                    foreach ($value as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $clean = [];
                        foreach ($row as $subKey => $subVal) {
                            if (! is_string($subKey) || ! preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $subKey)) {
                                continue;
                            }
                            if (is_array($subVal) || is_object($subVal)) {
                                continue;
                            }
                            if (is_string($subVal) && mb_strlen($subVal) > $maxString) {
                                $subVal = mb_substr($subVal, 0, $maxString);
                            }
                            if (is_scalar($subVal) || $subVal === null) {
                                $clean[$subKey] = $subVal;
                            }
                        }
                        if ($clean !== []) {
                            $rows[] = $clean;
                        }
                        if (count($rows) >= 100) {
                            break;
                        }
                    }
                    if ($rows === []) {
                        unset($input[$key]);
                    } else {
                        $input[$key] = $rows;
                    }

                    continue;
                }

                // Flat scalar lists (tags / multi-select).
                $list = [];
                foreach ($value as $item) {
                    if (is_array($item) || is_object($item)) {
                        continue;
                    }
                    if (is_string($item) && mb_strlen($item) > $maxString) {
                        $item = mb_substr($item, 0, $maxString);
                    }
                    if (is_scalar($item) || $item === null) {
                        $list[] = $item;
                    }
                    if (count($list) >= 100) {
                        break;
                    }
                }
                if ($list === []) {
                    unset($input[$key]);
                } else {
                    $input[$key] = $list;
                }
            } elseif (is_object($value)) {
                unset($input[$key]);
            }
        }

        return $input;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function sanitizePayload(array $payload, int $maxKeys = 100, int $maxString = 10000): array
    {
        return self::sanitizeInput($payload, $maxKeys, $maxString);
    }

    public static function assertSameOrigin(Request $request): void
    {
        if (! (bool) config('vforms.security.require_same_origin', true)) {
            return;
        }

        $origin = $request->headers->get('Origin') ?: $request->headers->get('Referer');
        if ($origin === null || $origin === '') {
            // Same-origin XHR from some browsers may omit Origin on GET; POST should have it.
            if ($request->isMethod('GET')) {
                return;
            }

            // Allow missing Origin for same-site form posts with session cookie + CSRF.
            return;
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $originHost = parse_url($origin, PHP_URL_HOST);

        if ($appHost && $originHost && ! hash_equals(Str::lower($appHost), Str::lower((string) $originHost))) {
            abort(403, 'Invalid origin.');
        }
    }

    /**
     * Block SSRF targets (loopback, link-local, private, metadata).
     *
     * Callers that perform HTTP must also disable redirect following
     * ({@see HttpDataSourceDriver}, {@see FormWebhookDispatcher}) so a public
     * URL cannot bounce to an internal host after this check.
     */
    public static function isSafeHttpUrl(string $url): bool
    {
        if ($url === '' || str_contains($url, "\0")) {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        // userinfo@host can confuse intermediaries and is never needed for datasources/webhooks.
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $scheme = Str::lower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = Str::lower((string) $parts['host']);
        if (in_array($host, [
            'localhost',
            'metadata.google.internal',
            'metadata',
            'metadata.aws.internal',
            'instance-data',
        ], true)) {
            return false;
        }

        if (str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
            || str_ends_with($host, '.lan')
        ) {
            return false;
        }

        // IPv6 literals / IPv4
        $ip = $host;
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $ip = substr($host, 1, -1);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        } else {
            // Resolve hostname once; fail closed on DNS failure.
            $records = @dns_get_record($host, DNS_A + DNS_AAAA);
            if ($records === false || $records === []) {
                // dns_get_record can fail in restricted envs — fall back to gethostbyname.
                $resolved = gethostbyname($host);
                if ($resolved === $host) {
                    return (bool) config('vforms.security.allow_unresolved_hosts', false);
                }
                if (! filter_var($resolved, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return false;
                }
            } else {
                foreach ($records as $record) {
                    $candidate = $record['ip'] ?? $record['ipv6'] ?? null;
                    if (! is_string($candidate)) {
                        continue;
                    }
                    if (! filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Public schema must not leak workflow ids or internal settings.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function publicSchema(array $schema): array
    {
        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];
        unset(
            $settings['workflow_id'],
            $settings['honeypot_field'],
            $settings['allowed_embed_origins'],
            $settings['access'],
            $settings['notifications'],
            $settings['webhook'],
            $settings['auto_reply'],
        );

        // Captcha: expose driver + site_key only (secrets stay in config).
        $captcha = is_array($settings['captcha'] ?? null) ? $settings['captcha'] : [];
        if (($captcha['enabled'] ?? false) === true) {
            $publicCaptcha = null;
            if (function_exists('app') && app()->bound(CaptchaVerifier::class)) {
                $publicCaptcha = app(CaptchaVerifier::class)->publicConfig($settings);
            }
            $settings['captcha'] = $publicCaptcha ?? [
                'enabled' => true,
                'driver' => (string) ($captcha['driver'] ?? 'none'),
                'site_key' => '',
            ];
        } else {
            unset($settings['captcha']);
        }

        // Prefill maps may leak internal attribute names — keep flags only.
        $prefill = is_array($settings['prefill'] ?? null) ? $settings['prefill'] : [];
        if (($prefill['enabled'] ?? false) === true) {
            $settings['prefill'] = [
                'enabled' => true,
                'from_query' => (bool) ($prefill['from_query'] ?? true),
                'from_auth' => (bool) ($prefill['from_auth'] ?? true),
                'from_token' => (bool) ($prefill['from_token'] ?? true),
            ];
        } else {
            unset($settings['prefill']);
        }

        $schema['settings'] = $settings;

        // Strip internal validation rule bags that may reveal DB columns; keep required flag via field.required.
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : [];
        foreach ($fields as $i => $field) {
            if (! is_array($field)) {
                continue;
            }
            unset($fields[$i]['validation'], $fields[$i]['meta_paths'], $fields[$i]['value_path'], $fields[$i]['label_path']);

            if ((string) ($field['type'] ?? '') === 'html') {
                $safe = FormHtmlContent::fromField($field);
                $fields[$i]['content'] = $safe;
                $fields[$i]['default'] = $safe;
            }

            $type = (string) ($field['type'] ?? '');
            if ($type === 'calculated') {
                unset($fields[$i]['validation']);
            }
            if ($type === 'repeater') {
                unset($fields[$i]['validation']);
                $subfields = is_array($field['subfields'] ?? null) ? $field['subfields'] : [];
                foreach ($subfields as $j => $sub) {
                    if (is_array($sub)) {
                        unset($subfields[$j]['validation'], $subfields[$j]['meta_paths']);
                    }
                }
                $fields[$i]['subfields'] = array_values($subfields);
            }
        }
        $schema['fields'] = array_values($fields);

        // Editor-only canvas / metadata — never send to public runtimes.
        unset($schema['meta']);

        return $schema;
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @return array<string, mixed>
     */
    public static function publicResolved(array $resolved): array
    {
        $out = [];
        foreach ($resolved as $name => $row) {
            if (! is_array($row)) {
                continue;
            }
            $out[$name] = [
                'value' => $row['value'] ?? null,
                'label' => (string) ($row['label'] ?? ''),
                // Meta used by client UX (labels); never trust inbound meta — outbound ok after server lookup.
                'meta' => is_array($row['meta'] ?? null) ? $row['meta'] : [],
            ];

            if (isset($row['items']) && is_array($row['items'])) {
                $items = [];
                foreach ($row['items'] as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $items[] = [
                        'value' => $item['value'] ?? null,
                        'label' => (string) ($item['label'] ?? ''),
                        'meta' => is_array($item['meta'] ?? null) ? $item['meta'] : [],
                    ];
                    if (count($items) >= 100) {
                        break;
                    }
                }
                $out[$name]['items'] = $items;
            }
        }

        return $out;
    }
}
