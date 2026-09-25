<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\DataSources;

use Voodflow\Vforms\Models\ModelIntegration;

/**
 * Catalog of Vforms-owned Model Integrations for Form data sources.
 */
final class ModelIntegrationCatalog
{
    /**
     * @return array<int|string, string>
     */
    public static function options(): array
    {
        return ModelIntegration::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public static function find(int | string | null $id): ?ModelIntegration
    {
        if ($id === null || $id === '') {
            return null;
        }

        return ModelIntegration::query()->find($id);
    }

    public static function available(): bool
    {
        return true;
    }
}
