<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\DataSources;

/**
 * Client/server typeahead helpers for large option lists.
 *
 * Drivers should push filtering to the remote store when possible; this helper
 * applies an in-memory filter with early exit so demos / APIs that ignore `q`
 * still return a bounded result set instead of thousands of rows.
 */
final class DataSourceSearchFilter
{
    /**
     * @param  list<array{value: mixed, label: string, meta?: array<string, mixed>}>  $rows
     * @return list<array{value: mixed, label: string, meta?: array<string, mixed>}>
     */
    public static function apply(array $rows, ?string $term, int $limit = 25): array
    {
        $limit = max(1, min(50, $limit));
        $needle = mb_strtolower(trim((string) $term));

        if ($needle === '') {
            return array_slice(array_values($rows), 0, $limit);
        }

        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (! self::matches($row, $needle)) {
                continue;
            }
            $out[] = $row;
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /**
     * @param  array{value?: mixed, label?: mixed, meta?: mixed}  $row
     */
    public static function matches(array $row, string $needleLower): bool
    {
        if ($needleLower === '') {
            return true;
        }

        $haystacks = [
            (string) ($row['label'] ?? ''),
            (string) ($row['value'] ?? ''),
        ];

        $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];
        foreach ($meta as $metaValue) {
            if (is_scalar($metaValue)) {
                $haystacks[] = (string) $metaValue;
            }
        }

        foreach ($haystacks as $hay) {
            if ($hay !== '' && str_contains(mb_strtolower($hay), $needleLower)) {
                return true;
            }
        }

        return false;
    }
}
