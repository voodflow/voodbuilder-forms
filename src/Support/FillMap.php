<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * fill_map is stored as target_field => meta_key. The field editor may hydrate
 * a Repeater (UUID map or list of {key,value} / {target,meta} rows).
 */
final class FillMap
{
    /**
     * Copy resolved meta into payload keys (same semantics as client fill_map).
     *
     * Used on /verify so dependent lookups (e.g. clearance_email ← email) are
     * enriched in the same request, before the client applies fill_map.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $fillMap  target_field => meta_key
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public static function applyToPayload(array $payload, array $fillMap, array $meta): array
    {
        foreach ($fillMap as $target => $metaKey) {
            $target = trim((string) $target);
            $metaKey = trim((string) $metaKey);
            if ($target === '' || $metaKey === '') {
                continue;
            }
            if (! array_key_exists($metaKey, $meta)) {
                continue;
            }
            $payload[$target] = $meta[$metaKey];
        }

        return $payload;
    }

    /**
     * @return array<string, string>
     */
    public static function toAssoc(mixed $state): array
    {
        if (! is_array($state) || $state === []) {
            return [];
        }

        $out = [];
        foreach ($state as $key => $item) {
            if (is_array($item)) {
                $target = trim((string) ($item['key'] ?? $item['target'] ?? ''));
                $meta = trim((string) ($item['value'] ?? $item['meta'] ?? ''));
                if ($target !== '' && $meta !== '') {
                    $out[$target] = $meta;
                }

                continue;
            }

            if (is_scalar($key) && is_scalar($item)) {
                $target = trim((string) $key);
                $meta = trim((string) $item);
                if ($target !== '' && $meta !== '') {
                    $out[$target] = $meta;
                }
            }
        }

        return $out;
    }

    /**
     * @return list<array{key: string, value: string}>
     */
    public static function toRepeaterItems(mixed $state): array
    {
        $items = [];
        foreach (self::toAssoc($state) as $target => $meta) {
            $items[] = [
                'key' => $target,
                'value' => $meta,
            ];
        }

        return $items;
    }

    /**
     * Assoc map vs Repeater rows (UUID-keyed or list).
     */
    public static function looksLikeAssoc(mixed $state): bool
    {
        if (! is_array($state) || $state === []) {
            return false;
        }

        $first = $state[array_key_first($state)];

        return ! is_array($first);
    }

    /**
     * Suggest target ⇒ meta when the meta key forms a contiguous tail of the field name
     * (segment-wise). E.g. student_first_name ← first_name, not last_name or bare name.
     *
     * @param  list<array<string, mixed>>  $fields
     * @param  list<string>  $metaKeys
     * @return array<string, string>
     */
    public static function suggestMappings(array $fields, array $metaKeys, ?string $excludeFieldName = null): array
    {
        $metaKeys = array_values(array_filter(array_map(
            static fn (mixed $key): string => trim((string) $key),
            $metaKeys,
        ), static fn (string $key): bool => $key !== ''));

        if ($metaKeys === []) {
            return [];
        }

        usort($metaKeys, static function (string $a, string $b): int {
            $segA = count(self::nameSegments($a));
            $segB = count(self::nameSegments($b));
            if ($segA !== $segB) {
                return $segB <=> $segA;
            }

            return mb_strlen($b) <=> mb_strlen($a);
        });

        $out = [];
        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }
            $target = trim((string) ($field['name'] ?? ''));
            if ($target === '' || ($excludeFieldName !== null && $target === $excludeFieldName)) {
                continue;
            }
            if (isset($out[$target])) {
                continue;
            }

            $targetSegments = self::nameSegments($target);
            foreach ($metaKeys as $meta) {
                if (self::metaMatchesFieldTail($targetSegments, self::nameSegments($meta))) {
                    $out[$target] = $meta;

                    break;
                }
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private static function nameSegments(string $name): array
    {
        $parts = preg_split('/[._]+/', mb_strtolower(trim($name))) ?: [];

        return array_values(array_filter(
            $parts,
            static fn (string $part): bool => $part !== '',
        ));
    }

    /**
     * Meta segments must equal the last N segments of the field (whole tokens, not substrings).
     *
     * @param  list<string>  $fieldSegments
     * @param  list<string>  $metaSegments
     */
    private static function metaMatchesFieldTail(array $fieldSegments, array $metaSegments): bool
    {
        $metaCount = count($metaSegments);
        $fieldCount = count($fieldSegments);

        if ($metaCount === 0 || $metaCount > $fieldCount) {
            return false;
        }

        return array_slice($fieldSegments, -$metaCount) === $metaSegments;
    }
}
