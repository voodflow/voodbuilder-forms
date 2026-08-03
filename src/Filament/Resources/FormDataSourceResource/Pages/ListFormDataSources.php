<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormDataSourceResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Voodflow\Vforms\Filament\Resources\FormDataSourceResource;

class ListFormDataSources extends ListRecords
{
    protected static string $resource = FormDataSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
