<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Prefill;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Voodflow\Vforms\Models\Form;

/**
 * Resolve initial field values from query string, auth user, or signed token.
 *
 * Per-form: schema.settings.prefill {
 *   enabled, from_query, from_auth, from_token,
 *   query_map: { field_name: query_key },
 *   auth_map: { field_name: user_attribute }
 * }
 */
final class FormPrefill
{
    /**
     * @return array<string, mixed> field_name => value
     */
    public function resolve(Form $form, ?Request $request = null, ?Authenticatable $user = null): array
    {
        $settings = $form->settings();
        $prefill = is_array($settings['prefill'] ?? null) ? $settings['prefill'] : [];

        if (! ($prefill['enabled'] ?? false)) {
            return [];
        }

        $request ??= request();
        $user ??= $request?->user() ?? auth()->user();

        $known = $this->knownFieldNames($form);
        $out = [];

        if (($prefill['from_query'] ?? true) && $request instanceof Request) {
            $queryMap = is_array($prefill['query_map'] ?? null) ? $prefill['query_map'] : [];
            if ($queryMap === []) {
                foreach ($known as $name) {
                    if ($request->query->has($name)) {
                        $value = $request->query($name);
                        if (is_scalar($value) || $value === null) {
                            $out[$name] = $value;
                        }
                    }
                }
            } else {
                foreach ($queryMap as $field => $queryKey) {
                    $field = (string) $field;
                    $queryKey = (string) $queryKey;
                    if ($field === '' || $queryKey === '' || ! in_array($field, $known, true)) {
                        continue;
                    }
                    if (! $request->query->has($queryKey)) {
                        continue;
                    }
                    $value = $request->query($queryKey);
                    if (is_scalar($value) || $value === null) {
                        $out[$field] = $value;
                    }
                }
            }
        }

        if (($prefill['from_auth'] ?? true) && $user instanceof Authenticatable) {
            $authMap = is_array($prefill['auth_map'] ?? null) ? $prefill['auth_map'] : [];
            if ($authMap === []) {
                $authMap = [
                    'email' => 'email',
                    'name' => 'name',
                ];
            }
            foreach ($authMap as $field => $attr) {
                $field = (string) $field;
                $attr = (string) $attr;
                if ($field === '' || $attr === '' || ! in_array($field, $known, true)) {
                    continue;
                }
                $value = data_get($user, $attr);
                if (is_scalar($value) || $value === null) {
                    $out[$field] = $value;
                }
            }
        }

        if (($prefill['from_token'] ?? true) && $request instanceof Request) {
            $token = (string) ($request->query('prefill_token') ?? $request->query('token') ?? '');
            if ($token !== '') {
                foreach ($this->decodeToken($token) as $field => $value) {
                    if (in_array($field, $known, true) && (is_scalar($value) || $value === null)) {
                        $out[$field] = $value;
                    }
                }
            }
        }

        return $out;
    }

    /**
     * Encode a field map as a signed prefill token (host / admin tooling).
     *
     * @param  array<string, mixed>  $values
     */
    public function encodeToken(array $values, ?int $ttlSeconds = null): string
    {
        $ttl = $ttlSeconds ?? (int) config('vforms.prefill.token_ttl', 86400);
        $payload = [
            'v' => 1,
            'exp' => time() + max(60, $ttl),
            'data' => $values,
        ];

        return Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>
     */
    public function decodeToken(string $token): array
    {
        try {
            $raw = Crypt::decryptString($token);
            /** @var mixed $decoded */
            $decoded = json_decode($raw, true);
            if (! is_array($decoded)) {
                return [];
            }
            $exp = (int) ($decoded['exp'] ?? 0);
            if ($exp > 0 && $exp < time()) {
                return [];
            }
            $data = $decoded['data'] ?? [];

            return is_array($data) ? $data : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<string>
     */
    private function knownFieldNames(Form $form): array
    {
        $names = [];
        foreach ($form->fields() as $field) {
            if (! is_array($field) || empty($field['name'])) {
                continue;
            }
            $name = (string) $field['name'];
            if (preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $name)) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
