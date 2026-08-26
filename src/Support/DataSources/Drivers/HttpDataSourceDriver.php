<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\DataSources\Drivers;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Voodflow\Vforms\Support\DataSources\Contracts\DataSourceDriverInterface;
use Voodflow\Vforms\Support\DataSources\Contracts\SuggestsMetaKeys;
use Voodflow\Vforms\Support\DataSources\DataSourceSearchFilter;
use Voodflow\Vforms\Support\DataSources\LookupMatch;
use Voodflow\Vforms\Support\RuntimeSecurity;
use Voodflow\Vforms\Support\TokenResolver;

/**
 * HTTP(S) data source for selects / lookup / typeahead.
 *
 * Config keys (typical):
 *   url, method, headers, query, body, query_param (search),
 *   response_path, value_path, label_path, meta_paths{},
 *   local_filter (bool, default true), min_query_length (int)
 *
 * For large remote catalogs the API should honor query_param. local_filter is a
 * safety net (demos / APIs that ignore `q`) and always caps results via limit.
 */
final class HttpDataSourceDriver implements DataSourceDriverInterface, SuggestsMetaKeys
{
    public function suggestMetaKeys(array $config = []): array
    {
        $metaPaths = $config['meta_paths'] ?? null;
        if (! is_array($metaPaths)) {
            return [];
        }

        return array_values(array_filter(
            array_map('strval', array_keys($metaPaths)),
            static fn (string $key): bool => $key !== '',
        ));
    }

    public function resolve(array $config, array $params = []): array
    {
        $url = (string) TokenResolver::resolve($config['url'] ?? '', $params);
        if ($url === '') {
            return [];
        }

        if (! (bool) config('vforms.http.allow_relative_urls', false)) {
            if (! str_starts_with($url, 'http://') && ! str_starts_with($url, 'https://')) {
                return [];
            }
        }

        if ((bool) config('vforms.security.block_ssrf', true)
            && ! RuntimeSecurity::isSafeHttpUrl($url)
        ) {
            return [];
        }

        $queryTerm = isset($params['query']) ? trim((string) $params['query']) : '';
        $minQuery = (int) ($config['min_query_length'] ?? config('vforms.data_sources.min_query_length', 0));
        $hasExactValue = isset($params['value']) && ($config['value_param'] ?? null);
        if ($minQuery > 0 && $queryTerm !== '' && mb_strlen($queryTerm) < $minQuery && ! $hasExactValue) {
            return [];
        }

        $method = strtoupper((string) ($config['method'] ?? 'GET'));
        $headers = is_array($config['headers'] ?? null) ? $config['headers'] : [];
        $query = is_array($config['query'] ?? null) ? $config['query'] : [];
        $body = is_array($config['body'] ?? null) ? $config['body'] : [];

        $searchParam = (string) ($config['query_param'] ?? 'q');
        if ($queryTerm !== '' && $searchParam !== '') {
            $query[$searchParam] = $queryTerm;
        }
        if ($hasExactValue) {
            $query[(string) $config['value_param']] = $params['value'];
        }

        $timeout = (int) config('vforms.http.timeout', 10);
        $connectTimeout = (int) config('vforms.http.connect_timeout', 5);

        // Never follow redirects: a public URL can 302 to loopback/metadata after SSRF checks.
        $pending = Http::timeout($timeout)
            ->connectTimeout($connectTimeout)
            ->withoutRedirecting()
            ->withHeaders($headers)
            ->acceptJson();

        $response = match ($method) {
            'POST' => $pending->post($url, array_merge($body, $query)),
            'PUT' => $pending->put($url, array_merge($body, $query)),
            default => $pending->get($url, $query),
        };

        if (! $response->successful()) {
            return [];
        }

        $json = $response->json();
        $path = (string) ($config['response_path'] ?? '');
        $rows = $path === '' ? $json : Arr::get($json, $path, []);

        if (! is_array($rows)) {
            return [];
        }

        // Single-object lookup: wrap as list.
        if ($rows !== [] && ! array_is_list($rows)) {
            $rows = [$rows];
        }

        $valuePath = (string) ($config['value_path'] ?? 'value');
        $labelPath = (string) ($config['label_path'] ?? 'label');
        $metaPaths = is_array($config['meta_paths'] ?? null) ? $config['meta_paths'] : [];
        $limit = isset($params['limit']) ? (int) $params['limit'] : (int) config('vforms.data_sources.max_limit', 25);
        $limit = max(1, min(50, $limit));
        $localFilter = (bool) ($config['local_filter'] ?? true);
        $needle = $localFilter && $queryTerm !== '' ? mb_strtolower($queryTerm) : '';
        $exactValue = isset($params['value']) ? trim((string) $params['value']) : '';
        $lookupKey = LookupMatch::normalize(
            isset($params['lookup_key'])
                ? (string) $params['lookup_key']
                : (string) ($config['lookup_key'] ?? LookupMatch::VALUE),
        );

        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $meta = [];
            foreach ($metaPaths as $key => $metaPath) {
                $meta[(string) $key] = Arr::get($row, (string) $metaPath);
            }

            $mapped = [
                'value' => Arr::get($row, $valuePath),
                'label' => (string) (Arr::get($row, $labelPath) ?? Arr::get($row, $valuePath) ?? ''),
                'meta' => $meta,
            ];

            if ($exactValue !== '' && ! LookupMatch::exactMatches($mapped, $exactValue, $lookupKey)) {
                continue;
            }

            if ($needle !== '') {
                $matches = LookupMatch::isValueKey($lookupKey)
                    ? DataSourceSearchFilter::matches($mapped, $needle)
                    : LookupMatch::contains($mapped, $needle, $lookupKey);
                if (! $matches) {
                    continue;
                }
            }

            $out[] = $mapped;
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }
}
