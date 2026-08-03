<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\ModelIntegrationResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Voodflow\Vforms\Filament\Resources\ModelIntegrationResource;

class ListModelIntegrations extends ListRecords
{
    protected static string $resource = ModelIntegrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
