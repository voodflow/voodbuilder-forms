<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\ModelIntegrations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;

/**
 * Introspect Eloquent models for the Vforms Model Integration admin UI.
 */
final class ModelAnalyzer
{
    /** @var array<string, array{fields: array<string, string>, relations: array<string, string>}> */
    private static array $cache = [];

    /**
     * @return array{fields: array<string, string>, relations: array<string, string>}
     */
    public static function analyze(?string $modelClass): array
    {
        if ($modelClass === null || $modelClass === '' || ! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
            return ['fields' => [], 'relations' => []];
        }

        if (isset(self::$cache[$modelClass])) {
            return self::$cache[$modelClass];
        }

        try {
            /** @var Model $model */
            $model = app($modelClass);
        } catch (\Throwable) {
            return ['fields' => [], 'relations' => []];
        }

        $fields = $model->getFillable();

        if ($fields === []) {
            try {
                $table = $model->getTable();
                if ($table !== '' && Schema::hasTable($table)) {
                    $fields = Schema::getColumnListing($table);
                }
            } catch (\Throwable) {
                $fields = [];
            }
        }

        $fieldOptions = collect($fields)
            ->merge(['id', 'created_at', 'updated_at'])
            ->unique()
            ->mapWithKeys(fn ($field) => [(string) $field => Str::headline(str_replace('_', ' ', (string) $field))])
            ->all();

        $relations = [];

        try {
            $reflection = new ReflectionClass($modelClass);

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if (
                    $method->isStatic()
                    || $method->isAbstract()
                    || $method->getName() === '__construct'
                    || $method->getNumberOfParameters() > 0
                ) {
                    continue;
                }

                try {
                    $relation = $model->{$method->getName()}();
                    if ($relation instanceof Relation) {
                        $relations[$method->getName()] = $relation->getRelated()::class;
                    }
                } catch (\Throwable) {
                    continue;
                }
            }
        } catch (\Throwable) {
            // ignore
        }

        return self::$cache[$modelClass] = [
            'fields' => $fieldOptions,
            'relations' => $relations,
        ];
    }

    /**
     * @return array<string, string> FQCN => label
     */
    public static function discoverModelOptions(?string $search = null): array
    {
        $excluded = array_map('strval', (array) config('vforms.model_integrations.excluded_models', []));
        $models = [];

        $configured = (array) config('vforms.model_integrations.discover_paths', []);
        $paths = $configured !== [] ? $configured : [app_path('Models')];

        foreach ($paths as $path) {
            if (! is_string($path) || $path === '' || ! File::isDirectory($path)) {
                continue;
            }

            foreach (File::allFiles($path) as $file) {
                $class = self::classFromPath($path, $file->getPathname());
                if ($class === null) {
                    continue;
                }

                if (! class_exists($class) || ! is_subclass_of($class, Model::class)) {
                    continue;
                }

                if (in_array($class, $excluded, true)) {
                    continue;
                }

                $models[$class] = class_basename($class) . ' (' . $class . ')';
            }
        }

        if (is_string($search) && $search !== '') {
            $needle = Str::lower($search);
            $models = array_filter(
                $models,
                fn (string $label, string $class): bool => str_contains(Str::lower($class), $needle)
                    || str_contains(Str::lower($label), $needle),
                ARRAY_FILTER_USE_BOTH
            );
        }

        asort($models);

        return $models;
    }

    public static function relatedClass(?string $modelClass, ?string $relationName): ?string
    {
        if ($modelClass === null || $relationName === null || $relationName === '') {
            return null;
        }

        return self::analyze($modelClass)['relations'][$relationName] ?? null;
    }

    private static function classFromPath(string $basePath, string $filePath): ?string
    {
        $basePath = rtrim(str_replace('\\', '/', $basePath), '/');
        $filePath = str_replace('\\', '/', $filePath);

        if (! str_starts_with($filePath, $basePath) || ! str_ends_with($filePath, '.php')) {
            return null;
        }

        $relative = trim(substr($filePath, strlen($basePath)), '/');
        $relative = substr($relative, 0, -4);

        // Default: app/Models → App\Models\…
        if (str_ends_with($basePath, '/Models') || str_ends_with($basePath, '/app/Models')) {
            return 'App\\Models\\' . str_replace('/', '\\', $relative);
        }

        return null;
    }
}
