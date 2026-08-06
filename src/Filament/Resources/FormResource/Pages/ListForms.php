<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Voodflow\Vforms\Filament\Concerns\ScopesListTableToCanonicalTranslationGroups;
use Voodflow\Vforms\Filament\Resources\FormResource;

class ListForms extends ListRecords
{
    use ScopesListTableToCanonicalTranslationGroups;

    protected static string $resource = FormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
