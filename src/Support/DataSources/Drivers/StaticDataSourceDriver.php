<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\DataSources\Drivers;

use Voodflow\Vforms\Support\DataSources\Contracts\DataSourceDriverInterface;
use Voodflow\Vforms\Support\DataSources\Contracts\SuggestsMetaKeys;
use Voodflow\Vforms\Support\DataSources\DataSourceSearchFilter;
use Voodflow\Vforms\Support\DataSources\LookupMatch;

/**
 * Inline rows stored on the FormDataSource (nocode catalogs).
 *
 * Config:
 *   rows: list<{value, label, meta?}>
 *   meta_keys?: list<string> — optional autocomplete hints when rows are empty
 */
final class StaticDataSourceDriver implements DataSourceDriverInterface, SuggestsMetaKeys
{
    public function suggestMetaKeys(array $config = []): array
    {
        $explicit = $config['meta_keys'] ?? null;
        if (is_array($explicit) && $explicit !== []) {
            return array_values(array_filter(
                array_map('strval', $explicit),
                static fn (string $key): bool => $key !== '',
            ));
        }

        $keys = [];
        foreach ($this->normalizedRows($config) as $row) {
            $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];
            foreach (array_keys($meta) as $key) {
                $keys[(string) $key] = true;
            }
        }

        return array_keys($keys);
    }

    public function resolve(array $config, array $params = []): array
    {
        $rows = $this->normalizedRows($config);
        $lookupKey = LookupMatch::normalize(
            isset($params['lookup_key'])
                ? (string) $params['lookup_key']
                : (string) ($config['lookup_key'] ?? LookupMatch::VALUE),
        );

        $value = isset($params['value']) ? trim((string) $params['value']) : '';
        if ($value !== '') {
            return array_values(array_filter(
                $rows,
                static fn (array $row): bool => LookupMatch::exactMatches($row, $value, $lookupKey),
            ));
        }

        $query = isset($params['query']) ? trim((string) $params['query']) : '';
        $limit = max(1, min(100, (int) ($params['limit'] ?? $config['limit'] ?? 50)));

        if ($query === '') {
            return array_slice(array_values($rows), 0, $limit);
        }

        if (! LookupMatch::isValueKey($lookupKey)) {
            $needle = mb_strtolower($query);
            $out = [];
            foreach ($rows as $row) {
                if (! LookupMatch::contains($row, $needle, $lookupKey)) {
                    continue;
                }
                $out[] = $row;
                if (count($out) >= $limit) {
                    break;
                }
            }

            return $out;
        }

        return DataSourceSearchFilter::apply($rows, $query, $limit);
    }

    /**
     * @param  array<string, mixed>  $config
     * @return list<array{value: mixed, label: string, meta: array<string, mixed>}>
     */
    private function normalizedRows(array $config): array
    {
        $raw = $config['rows'] ?? null;
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $row) {
            if (! is_array($row) || ! array_key_exists('value', $row)) {
                continue;
            }

            $out[] = [
                'value' => $row['value'],
                'label' => (string) ($row['label'] ?? $row['value'] ?? ''),
                'meta' => is_array($row['meta'] ?? null) ? $row['meta'] : [],
            ];
        }

        return $out;
    }
}
