<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Voodflow\Vforms\Support\FormTranslationGroupQuery;

trait ScopesListTableToCanonicalTranslationGroups
{
    protected function getTableQuery(): Builder | Relation | null
    {
        $query = parent::getTableQuery();

        if (! $query instanceof Builder) {
            return $query;
        }

        return FormTranslationGroupQuery::canonicalOnly($query);
    }
}
