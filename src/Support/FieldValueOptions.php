<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Throwable;
use Voodflow\Vforms\Support\DataSources\DataSourceManager;

/**
 * Builds value → label maps for Visibility (and similar) Value selects.
 *
 * Static field.options stay local; fields with data_source resolve via
 * {@see DataSourceManager::resolveForField()} (HTTP / eloquent / callback).
 */
final class FieldValueOptions
{
    public const DEFAULT_LIMIT = 50;

    /**
     * @param  list<array<string, mixed>>|array<int|string, mixed>  $fields
     */
    public static function findField(array $fields, string $name): ?array
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }
            if (trim((string) ($field['name'] ?? '')) === $name) {
                return $field;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  (callable(array<string, mixed>, array<string, mixed>): list<array{value: mixed, label: string, meta?: array<string, mixed>}>)|null  $resolver
     * @return array<string, string>
     */
    public static function labeled(
        array $field,
        mixed $current = null,
        ?string $search = null,
        ?callable $resolver = null,
        int $limit = self::DEFAULT_LIMIT,
    ): array {
        $out = [];
        $sourceKey = trim((string) ($field['data_source'] ?? ''));
        $search = $search !== null ? trim($search) : null;
        $limit = max(1, min(50, $limit));

        if ($sourceKey !== '') {
            $resolver ??= static function (array $f, array $params): array {
                /** @var DataSourceManager $manager */
                $manager = app(DataSourceManager::class);

                return $manager->resolveForField($f, $params);
            };

            try {
                $rows = $resolver($field, [
                    'query' => $search ?? '',
                    'limit' => $limit,
                    'context' => [],
                ]);
            } catch (Throwable) {
                $rows = [];
            }

            if (! is_array($rows)) {
                $rows = [];
            }

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                self::putOption($out, $row['value'] ?? null, (string) ($row['label'] ?? ''));
            }
        } else {
            $options = is_array($field['options'] ?? null) ? $field['options'] : [];
            foreach ($options as $option) {
                if (is_array($option)) {
                    $value = $option['value'] ?? null;
                    $label = trim((string) ($option['label'] ?? $value ?? ''));
                    self::putOption($out, $value, $label);

                    continue;
                }

                if (is_scalar($option) && filled((string) $option)) {
                    self::putOption($out, $option, (string) $option);
                }
            }

            if ($search !== null && $search !== '') {
                $needle = mb_strtolower($search);
                $out = array_filter(
                    $out,
                    static fn (string $label, string $value): bool => str_contains(mb_strtolower($label), $needle)
                        || str_contains(mb_strtolower($value), $needle),
                    ARRAY_FILTER_USE_BOTH,
                );
            }
        }

        self::ensureCurrent($out, $current);

        if ($search !== null && $search !== '' && ! array_key_exists($search, $out)) {
            $out[$search] = $search;
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>|array<int|string, mixed>  $fields
     * @param  (callable(array<string, mixed>, array<string, mixed>): list<array{value: mixed, label: string, meta?: array<string, mixed>}>)|null  $resolver
     * @return array<string, string>
     */
    public static function forReferencedField(
        array $fields,
        string $fieldName,
        mixed $current = null,
        ?string $search = null,
        ?callable $resolver = null,
        int $limit = self::DEFAULT_LIMIT,
    ): array {
        $field = self::findField($fields, $fieldName);
        if ($field === null) {
            $out = [];
            self::ensureCurrent($out, $current);
            if ($search !== null && ($search = trim($search)) !== '' && ! array_key_exists($search, $out)) {
                $out[$search] = $search;
            }

            return $out;
        }

        return self::labeled($field, $current, $search, $resolver, $limit);
    }

    /**
     * @param  array<string, string>  $out
     */
    private static function putOption(array &$out, mixed $value, string $label): void
    {
        if ($value === null || is_array($value)) {
            return;
        }

        $key = is_bool($value)
            ? ($value ? '1' : '0')
            : trim((string) $value);

        if ($key === '') {
            return;
        }

        $label = trim($label);
        $out[$key] = $label !== '' ? $label : $key;
    }

    /**
     * @param  array<string, string>  $out
     */
    private static function ensureCurrent(array &$out, mixed $current): void
    {
        if (! is_scalar($current) || ! filled((string) $current)) {
            return;
        }

        $key = (string) $current;
        if (! array_key_exists($key, $out)) {
            $out[$key] = $key;
        }
    }
}
