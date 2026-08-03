<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormDataSourceResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Voodflow\Vforms\Filament\Resources\FormDataSourceResource;

class CreateFormDataSource extends CreateRecord
{
    protected static string $resource = FormDataSourceResource::class;
}
