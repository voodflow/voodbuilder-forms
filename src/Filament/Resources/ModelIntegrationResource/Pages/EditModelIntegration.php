<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\ModelIntegrationResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Voodflow\Vforms\Filament\Resources\ModelIntegrationResource;

class EditModelIntegration extends EditRecord
{
    protected static string $resource = ModelIntegrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
