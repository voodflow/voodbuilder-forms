<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support\DataSources\Drivers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Voodflow\VoodbuilderForms\Support\DataSources\Contracts\DataSourceDriverInterface;

/**
 * Eloquent allow-listed model lookups.
 *
 * Config:
 *   model (FQCN, must be in config eloquence_allowlist),
 *   value_column, label_column, search_columns[], filters{}, meta_columns{},
 *   limit
 */
final class EloquentDataSourceDriver implements DataSourceDriverInterface
{
    public function resolve(array $config, array $params = []): array
    {
        $modelClass = (string) ($config['model'] ?? '');
        $allowlist = config('voodbuilder-forms.eloquent_allowlist', []);

        if ($modelClass === '' || ! is_array($allowlist) || ! in_array($modelClass, $allowlist, true)) {
            return [];
        }

        if (! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
            return [];
        }

        /** @var Builder<Model> $query */
        $query = $modelClass::query();

        $filters = is_array($config['filters'] ?? null) ? $config['filters'] : [];
        foreach ($filters as $column => $value) {
            $query->where((string) $column, $value);
        }

        $valueColumn = (string) ($config['value_column'] ?? 'id');
        $labelColumn = (string) ($config['label_column'] ?? $valueColumn);
        $searchColumns = is_array($config['search_columns'] ?? null) ? $config['search_columns'] : [$labelColumn];

        if (isset($params['value'])) {
            $query->where($valueColumn, $params['value']);
        }

        if (isset($params['query']) && filled($params['query'])) {
            $term = (string) $params['query'];
            $query->where(function (Builder $q) use ($searchColumns, $term): void {
                foreach ($searchColumns as $i => $column) {
                    $method = $i === 0 ? 'where' : 'orWhere';
                    $q->{$method}((string) $column, 'like', '%'.$term.'%');
                }
            });
        }

        $limit = (int) ($params['limit'] ?? $config['limit'] ?? 25);
        $limit = max(1, min($limit, 100));

        $metaColumns = is_array($config['meta_columns'] ?? null) ? $config['meta_columns'] : [];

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
}
