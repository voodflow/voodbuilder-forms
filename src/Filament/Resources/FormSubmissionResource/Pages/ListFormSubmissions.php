<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormSubmissionResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Voodflow\Vforms\Filament\Resources\FormSubmissionResource;

class ListFormSubmissions extends ListRecords
{
    protected static string $resource = FormSubmissionResource::class;
}
