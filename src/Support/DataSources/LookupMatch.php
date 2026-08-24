<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\DataSources;

/**
 * Exact / search match against a data-source row's Value or a meta key.
 *
 * Empty, "value", or "__value__" → primary Value column.
 * Any other string → row.meta[key] (Static / HTTP) or mapped DB column (Eloquent).
 */
final class LookupMatch
{
    public const VALUE = 'value';

    public static function normalize(?string $key): string
    {
        $key = trim((string) $key);

        if ($key === '' || $key === self::VALUE || $key === '__value__') {
            return self::VALUE;
        }

        return $key;
    }

    public static function isValueKey(?string $key): bool
    {
        return self::normalize($key) === self::VALUE;
    }

    /**
     * @param  array{value?: mixed, label?: mixed, meta?: mixed}  $row
     */
    public static function exactMatches(array $row, string $needle, ?string $lookupKey = null): bool
    {
        $needle = trim($needle);
        if ($needle === '') {
            return false;
        }

        return self::haystack($row, $lookupKey) === $needle;
    }

    /**
     * @param  array{value?: mixed, label?: mixed, meta?: mixed}  $row
     */
    public static function contains(array $row, string $needleLower, ?string $lookupKey = null): bool
    {
        if ($needleLower === '') {
            return true;
        }

        $hay = mb_strtolower(self::haystack($row, $lookupKey));

        return $hay !== '' && str_contains($hay, $needleLower);
    }

    /**
     * @param  array{value?: mixed, label?: mixed, meta?: mixed}  $row
     */
    public static function haystack(array $row, ?string $lookupKey = null): string
    {
        $key = self::normalize($lookupKey);

        if ($key === self::VALUE) {
            return (string) ($row['value'] ?? '');
        }

        $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];
        $metaValue = $meta[$key] ?? null;

        if (is_scalar($metaValue) || $metaValue === null) {
            return (string) ($metaValue ?? '');
        }

        return '';
    }

    /**
     * Options for Filament selects: Value + meta keys.
     *
     * @param  list<string>  $metaKeys
     * @return array<string, string>
     */
    public static function selectOptions(array $metaKeys, string $valueLabel = 'Value (primary)'): array
    {
        $out = [self::VALUE => $valueLabel];

        foreach ($metaKeys as $key) {
            $key = trim((string) $key);
            if ($key === '' || $key === self::VALUE || isset($out[$key])) {
                continue;
            }
            $out[$key] = $key;
        }

        return $out;
    }
}
