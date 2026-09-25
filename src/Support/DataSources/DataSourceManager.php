<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\DataSources;

use Voodflow\Vforms\Enums\DataSourceDriver;
use Voodflow\Vforms\Models\FormDataSource;
use Voodflow\Vforms\Support\DataSources\Contracts\DataSourceDriverInterface;
use Voodflow\Vforms\Support\DataSources\Contracts\SuggestsMetaKeys;
use Voodflow\Vforms\Support\DataSources\Drivers\CallbackDataSourceDriver;
use Voodflow\Vforms\Support\DataSources\Drivers\EloquentDataSourceDriver;
use Voodflow\Vforms\Support\DataSources\Drivers\HttpDataSourceDriver;
use Voodflow\Vforms\Support\DataSources\Drivers\StaticDataSourceDriver;

/**
 * Resolves FormDataSource records through pluggable drivers.
 *
 * Forms fields reference sources by slug/uuid; this manager is the only place
 * that knows about HTTP / Model Integration / callbacks — keeping field schema portable.
 */
final class DataSourceManager
{
    /** @var array<string, DataSourceDriverInterface> */
    private array $drivers = [];

    /** @var array<string, callable|class-string> */
    private array $callbacks = [];

    public function __construct()
    {
        $configured = config('vforms.callbacks', []);
        if (is_array($configured)) {
            $this->callbacks = $configured;
        }

        $this->drivers = [
            DataSourceDriver::Http->value => new HttpDataSourceDriver,
            DataSourceDriver::Eloquent->value => new EloquentDataSourceDriver,
            DataSourceDriver::Static->value => new StaticDataSourceDriver,
            DataSourceDriver::Callback->value => new CallbackDataSourceDriver($this->callbacks),
        ];
    }

    public function registerDriver(string $name, DataSourceDriverInterface $driver): void
    {
        $this->drivers[$name] = $driver;
    }

    public function registerCallback(string $name, callable | string $callback): void
    {
        $this->callbacks[$name] = $callback;
        $this->drivers[DataSourceDriver::Callback->value] = new CallbackDataSourceDriver($this->callbacks);
    }

    /**
     * Meta keys a FormDataSource may expose for Checks / gates token autocomplete.
     *
     * @return list<string>
     */
    public function suggestMetaKeysForSource(string $sourceKey): array
    {
        $source = FormDataSource::query()
            ->where(function ($q) use ($sourceKey): void {
                $q->where('slug', $sourceKey)->orWhere('id', $sourceKey);
            })
            ->first();

        if ($source === null) {
            return [];
        }

        $driverName = $source->driver instanceof DataSourceDriver
            ? $source->driver->value
            : (string) $source->driver;

        $driver = $this->drivers[$driverName] ?? null;
        if (! $driver instanceof SuggestsMetaKeys) {
            return [];
        }

        return $driver->suggestMetaKeys($source->driverConfig());
    }

    /**
     * @param  array<string, mixed>  $params
     * @return list<array{value: mixed, label: string, meta: array<string, mixed>}>
     */
    public function resolve(string $sourceKey, array $params = []): array
    {
        $source = FormDataSource::query()
            ->where('enabled', true)
            ->where(function ($q) use ($sourceKey): void {
                $q->where('slug', $sourceKey)->orWhere('id', $sourceKey);
            })
            ->first();

        if ($source === null) {
            return [];
        }

        $driverName = $source->driver instanceof DataSourceDriver
            ? $source->driver->value
            : (string) $source->driver;

        $driver = $this->drivers[$driverName] ?? null;
        if ($driver === null) {
            return [];
        }

        return $driver->resolve($source->driverConfig(), $params);
    }

    /**
     * Resolve for a field definition and merge field-level meta_paths overrides.
     *
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $params
     * @return list<array{value: mixed, label: string, meta: array<string, mixed>}>
     */
    public function resolveForField(array $field, array $params = []): array
    {
        $sourceKey = (string) ($field['data_source'] ?? '');
        if ($sourceKey === '') {
            $static = $field['options'] ?? [];
            if (! is_array($static)) {
                return [];
            }

            $out = [];
            foreach ($static as $option) {
                if (is_array($option)) {
                    $out[] = [
                        'value' => $option['value'] ?? null,
                        'label' => (string) ($option['label'] ?? $option['value'] ?? ''),
                        'meta' => is_array($option['meta'] ?? null) ? $option['meta'] : [],
                    ];
                }
            }

            return $out;
        }

        $params = $this->withLookupKey($field, $sourceKey, $params);
        $rows = $this->resolve($sourceKey, $params);
        $metaPaths = is_array($field['meta_paths'] ?? null) ? $field['meta_paths'] : [];

        if ($metaPaths === []) {
            return $rows;
        }

        // Field-level meta_paths remap from row.meta or raw — drivers already
        // populate meta from source config; field paths act as aliases.
        // Skip null aliases so missing paths do not inject phantom nulls
        // (is_false(null) would fire gates while is_not_null hides bypasses).
        return array_map(static function (array $row) use ($metaPaths): array {
            $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];
            foreach ($metaPaths as $key => $path) {
                if (array_key_exists((string) $key, $meta) || ! is_string($path) || $path === '') {
                    continue;
                }
                $value = data_get($row, $path);
                if ($value === null) {
                    $value = data_get($meta, $path);
                }
                if ($value !== null) {
                    $meta[(string) $key] = $value;
                }
            }
            $row['meta'] = $meta;

            return $row;
        }, $rows);
    }

    /**
     * Field override → data-source default → Value.
     *
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function withLookupKey(array $field, string $sourceKey, array $params): array
    {
        if (isset($params['lookup_key']) && trim((string) $params['lookup_key']) !== '') {
            $params['lookup_key'] = LookupMatch::normalize((string) $params['lookup_key']);

            return $params;
        }

        $fromField = trim((string) ($field['data_source_lookup_key'] ?? ''));
        if ($fromField !== '') {
            $params['lookup_key'] = LookupMatch::normalize($fromField);

            return $params;
        }

        $source = FormDataSource::query()
            ->where(function ($q) use ($sourceKey): void {
                $q->where('slug', $sourceKey)->orWhere('id', $sourceKey);
            })
            ->first();

        $fromSource = is_array($source?->driverConfig())
            ? trim((string) ($source->driverConfig()['lookup_key'] ?? ''))
            : '';

        $params['lookup_key'] = LookupMatch::normalize($fromSource);

        return $params;
    }
}
