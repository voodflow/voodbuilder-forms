<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Voodflow\Vforms\Filament\Resources\FormResource;

class CreateForm extends CreateRecord
{
    protected static string $resource = FormResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return FormResource::mutateSchemaBeforeSave($data);
    }
}
