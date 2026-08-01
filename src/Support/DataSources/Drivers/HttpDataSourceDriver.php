<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support\DataSources\Drivers;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Voodflow\VoodbuilderForms\Support\DataSources\Contracts\DataSourceDriverInterface;
use Voodflow\VoodbuilderForms\Support\TokenResolver;

/**
 * HTTP(S) data source for selects / lookup / typeahead.
 *
 * Config keys (typical):
 *   url, method, headers, query, body, query_param (search),
 *   response_path, value_path, label_path, meta_paths{}
 */
final class HttpDataSourceDriver implements DataSourceDriverInterface
{
    public function resolve(array $config, array $params = []): array
    {
        $url = (string) TokenResolver::resolve($config['url'] ?? '', $params);
        if ($url === '') {
            return [];
        }

        if (! (bool) config('voodbuilder-forms.http.allow_relative_urls', false)) {
            if (! str_starts_with($url, 'http://') && ! str_starts_with($url, 'https://')) {
                return [];
            }
        }

        if ((bool) config('voodbuilder-forms.security.block_ssrf', true)
            && ! \Voodflow\VoodbuilderForms\Support\RuntimeSecurity::isSafeHttpUrl($url)
        ) {
            return [];
        }

        $method = strtoupper((string) ($config['method'] ?? 'GET'));
        $headers = is_array($config['headers'] ?? null) ? $config['headers'] : [];
        $query = is_array($config['query'] ?? null) ? $config['query'] : [];
        $body = is_array($config['body'] ?? null) ? $config['body'] : [];

        $searchParam = (string) ($config['query_param'] ?? 'q');
        if (isset($params['query']) && $searchParam !== '') {
            $query[$searchParam] = $params['query'];
        }
        if (isset($params['value']) && ($config['value_param'] ?? null)) {
            $query[(string) $config['value_param']] = $params['value'];
        }

        $timeout = (int) config('voodbuilder-forms.http.timeout', 10);
        $connectTimeout = (int) config('voodbuilder-forms.http.connect_timeout', 5);

        $pending = Http::timeout($timeout)
            ->connectTimeout($connectTimeout)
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

        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $meta = [];
            foreach ($metaPaths as $key => $metaPath) {
                $meta[(string) $key] = Arr::get($row, (string) $metaPath);
            }

            $out[] = [
                'value' => Arr::get($row, $valuePath),
                'label' => (string) (Arr::get($row, $labelPath) ?? Arr::get($row, $valuePath) ?? ''),
                'meta' => $meta,
            ];
        }

        $limit = isset($params['limit']) ? (int) $params['limit'] : null;
        if ($limit !== null && $limit > 0) {
            $out = array_slice($out, 0, $limit);
        }

        return $out;
    }
}
