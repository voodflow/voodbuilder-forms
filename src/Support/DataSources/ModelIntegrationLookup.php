<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\DataSources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Resolves lookup columns from a Model Integration field definition.
 *
 * Value is always the model primary key. Label / search / meta come from the
 * integration's essential fields — the same allow-list used by Voodflow.
 */
final class ModelIntegrationLookup
{
    private const LABEL_CANDIDATES = [
        'name',
        'title',
        'label',
        'email',
        'full_name',
        'display_name',
        'username',
    ];

    private const SEARCH_EXCLUDED = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Normalize essential field names from ModelIntegration::getNormalizedFields().
     *
     * @param  array<int|string, mixed>  $essential
     * @return list<string>
     */
    public static function essentialFieldNames(array $essential): array
    {
        $names = [];

        foreach ($essential as $key => $value) {
            if (is_int($key) && is_string($value) && $value !== '') {
                $names[] = $value;

                continue;
            }

            if (is_string($key) && $key !== '') {
                $names[] = $key;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @param  list<string>  $essentialFields
     * @return array{
     *     value_column: string,
     *     label_column: string,
     *     search_columns: list<string>,
     *     meta_columns: array<string, string>
     * }
     */
    public static function columnsFor(string $modelClass, array $essentialFields): array
    {
        $keyName = 'id';

        if (class_exists($modelClass) && is_subclass_of($modelClass, Model::class)) {
            /** @var Model $model */
            $model = new $modelClass;
            $keyName = $model->getKeyName();
        }

        $labelColumn = self::guessLabelColumn($essentialFields, $keyName);
        $searchColumns = self::searchColumns($essentialFields, $keyName);
        $metaColumns = [];

        foreach ($essentialFields as $field) {
            if ($field === $keyName || $field === $labelColumn) {
                continue;
            }

            if (in_array($field, self::SEARCH_EXCLUDED, true)) {
                continue;
            }

            $metaColumns[$field] = $field;
        }

        return [
            'value_column' => $keyName,
            'label_column' => $labelColumn,
            'search_columns' => $searchColumns === [] ? [$labelColumn] : $searchColumns,
            'meta_columns' => $metaColumns,
        ];
    }

    /**
     * @param  list<string>  $essentialFields
     */
    public static function guessLabelColumn(array $essentialFields, string $keyName): string
    {
        foreach (self::LABEL_CANDIDATES as $candidate) {
            if (in_array($candidate, $essentialFields, true)) {
                return $candidate;
            }
        }

        foreach ($essentialFields as $field) {
            if ($field !== $keyName && ! in_array($field, self::SEARCH_EXCLUDED, true)) {
                return $field;
            }
        }

        return $keyName;
    }

    /**
     * @param  list<string>  $essentialFields
     * @return list<string>
     */
    public static function searchColumns(array $essentialFields, string $keyName): array
    {
        $columns = [];

        foreach ($essentialFields as $field) {
            if ($field === $keyName || in_array($field, self::SEARCH_EXCLUDED, true)) {
                continue;
            }

            // Skip obvious non-text attributes for LIKE search.
            if (Str::endsWith($field, ['_at', '_id']) || $field === 'id') {
                continue;
            }

            $columns[] = $field;
        }

        return $columns;
    }
}
