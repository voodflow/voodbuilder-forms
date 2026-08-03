<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormDataSourceResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Voodflow\Vforms\Filament\Resources\FormDataSourceResource;

class EditFormDataSource extends EditRecord
{
    protected static string $resource = FormDataSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
