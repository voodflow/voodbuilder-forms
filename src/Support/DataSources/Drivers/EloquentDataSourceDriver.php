<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\DataSources\Drivers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Voodflow\Vforms\Support\DataSources\Contracts\DataSourceDriverInterface;
use Voodflow\Vforms\Support\DataSources\Contracts\SuggestsMetaKeys;
use Voodflow\Vforms\Support\DataSources\LookupMatch;
use Voodflow\Vforms\Support\DataSources\ModelIntegrationCatalog;
use Voodflow\Vforms\Support\DataSources\ModelIntegrationLookup;

/**
 * Model Integration lookups (preferred) with legacy Eloquent FQCN fallback.
 *
 * Preferred config:
 *   model_integration_id — id of vforms_model_integrations row
 *
 * Legacy config (deprecated):
 *   model (FQCN, must be in config vforms.eloquent_allowlist),
 *   value_column, label_column, search_columns[], filters{}, meta_columns{},
 *   limit
 */
final class EloquentDataSourceDriver implements DataSourceDriverInterface, SuggestsMetaKeys
{
    public function suggestMetaKeys(array $config = []): array
    {
        $resolved = $this->resolveLookupConfig($config);
        if ($resolved === null) {
            return [];
        }

        return array_values(array_filter(
            array_map('strval', array_keys($resolved['metaColumns'])),
            static fn (string $key): bool => $key !== '',
        ));
    }

    public function resolve(array $config, array $params = []): array
    {
        $resolved = $this->resolveLookupConfig($config);

        if ($resolved === null) {
            return [];
        }

        [
            'modelClass' => $modelClass,
            'valueColumn' => $valueColumn,
            'labelColumn' => $labelColumn,
            'searchColumns' => $searchColumns,
            'metaColumns' => $metaColumns,
            'filters' => $filters,
        ] = $resolved;

        /** @var Builder<Model> $query */
        $query = $modelClass::query();

        foreach ($filters as $column => $value) {
            $query->where((string) $column, $value);
        }

        $lookupKey = LookupMatch::normalize(
            isset($params['lookup_key'])
                ? (string) $params['lookup_key']
                : (string) ($config['lookup_key'] ?? LookupMatch::VALUE),
        );
        $exactColumn = $this->columnForLookupKey(
            $lookupKey,
            $valueColumn,
            $labelColumn,
            $searchColumns,
            $metaColumns,
        );

        if (isset($params['value'])) {
            $query->where($exactColumn, $params['value']);
        }

        if (isset($params['query']) && filled($params['query'])) {
            $term = (string) $params['query'];
            $columnsForSearch = LookupMatch::isValueKey($lookupKey)
                ? $searchColumns
                : [$exactColumn];
            $query->where(function (Builder $q) use ($columnsForSearch, $term): void {
                foreach ($columnsForSearch as $i => $column) {
                    $method = $i === 0 ? 'where' : 'orWhere';
                    $q->{$method}((string) $column, 'like', '%' . $term . '%');
                }
            });
        }

        $limit = (int) ($params['limit'] ?? $config['limit'] ?? 25);
        $limit = max(1, min($limit, 100));

        return $query->limit($limit)->get()->map(function (Model $model) use ($valueColumn, $labelColumn, $metaColumns): array {
            $meta = [];
            foreach ($metaColumns as $key => $column) {
                $meta[(string) $key] = data_get($model, (string) $column);
            }

            return [
                'value' => data_get($model, $valueColumn),
                'label' => (string) (data_get($model, $labelColumn) ?? ''),
                'meta' => $meta,
            ];
        })->all();
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{
     *     modelClass: class-string<Model>,
     *     valueColumn: string,
     *     labelColumn: string,
     *     searchColumns: list<string>,
     *     metaColumns: array<string, string>,
     *     filters: array<string, mixed>
     * }|null
     */
    private function resolveLookupConfig(array $config): ?array
    {
        $integrationId = $config['model_integration_id'] ?? null;

        if ($integrationId !== null && $integrationId !== '') {
            return $this->fromModelIntegration($integrationId, $config);
        }

        return $this->fromLegacyEloquentConfig($config);
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{
     *     modelClass: class-string<Model>,
     *     valueColumn: string,
     *     labelColumn: string,
     *     searchColumns: list<string>,
     *     metaColumns: array<string, string>,
     *     filters: array<string, mixed>
     * }|null
     */
    private function fromModelIntegration(int | string $integrationId, array $config): ?array
    {
        $integration = ModelIntegrationCatalog::find($integrationId);

        if ($integration === null) {
            return null;
        }

        $modelClass = (string) ($integration->model_class ?? '');

        if ($modelClass === '' || ! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
            return null;
        }

        $normalized = $integration->getNormalizedFields();

        $essential = ModelIntegrationLookup::essentialFieldNames(
            is_array($normalized['essential'] ?? null) ? $normalized['essential'] : []
        );

        $columns = ModelIntegrationLookup::columnsFor($modelClass, $essential);
        $filters = is_array($config['filters'] ?? null) ? $config['filters'] : [];

        return [
            'modelClass' => $modelClass,
            'valueColumn' => $columns['value_column'],
            'labelColumn' => $columns['label_column'],
            'searchColumns' => $columns['search_columns'],
            'metaColumns' => $columns['meta_columns'],
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{
     *     modelClass: class-string<Model>,
     *     valueColumn: string,
     *     labelColumn: string,
     *     searchColumns: list<string>,
     *     metaColumns: array<string, string>,
     *     filters: array<string, mixed>
     * }|null
     */
    private function fromLegacyEloquentConfig(array $config): ?array
    {
        $modelClass = (string) ($config['model'] ?? '');
        $allowlist = config('vforms.eloquent_allowlist', []);

        if ($modelClass === '' || ! is_array($allowlist) || ! in_array($modelClass, $allowlist, true)) {
            return null;
        }

        if (! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
            return null;
        }

        $valueColumn = (string) ($config['value_column'] ?? 'id');
        $labelColumn = (string) ($config['label_column'] ?? $valueColumn);
        $searchColumns = is_array($config['search_columns'] ?? null) ? $config['search_columns'] : [$labelColumn];
        $metaColumns = is_array($config['meta_columns'] ?? null) ? $config['meta_columns'] : [];
        $filters = is_array($config['filters'] ?? null) ? $config['filters'] : [];

        return [
            'modelClass' => $modelClass,
            'valueColumn' => $valueColumn,
            'labelColumn' => $labelColumn,
            'searchColumns' => array_values(array_map('strval', $searchColumns)),
            'metaColumns' => $metaColumns,
            'filters' => $filters,
        ];
    }

    /**
     * Map UI lookup key (value | meta alias | physical column) to a safe DB column.
     *
     * @param  list<string>  $searchColumns
     * @param  array<string, string>  $metaColumns
     */
    private function columnForLookupKey(
        string $lookupKey,
        string $valueColumn,
        string $labelColumn,
        array $searchColumns,
        array $metaColumns,
    ): string {
        if (LookupMatch::isValueKey($lookupKey)) {
            return $valueColumn;
        }

        if ($lookupKey === 'label') {
            return $labelColumn;
        }

        if (isset($metaColumns[$lookupKey]) && is_string($metaColumns[$lookupKey]) && $metaColumns[$lookupKey] !== '') {
            return $metaColumns[$lookupKey];
        }

        $allowed = array_values(array_unique(array_filter([
            $valueColumn,
            $labelColumn,
            ...array_map('strval', $searchColumns),
            ...array_map('strval', array_values($metaColumns)),
        ])));

        if (in_array($lookupKey, $allowed, true)) {
            return $lookupKey;
        }

        return $valueColumn;
    }
}
