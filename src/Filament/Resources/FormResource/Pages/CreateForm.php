<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Voodflow\Vforms\Filament\Resources\FormResource;

class CreateForm extends CreateRecord
{
    use CachesBuilderPreview;
    use EvaluatesRulePreview;
    use SpacesFormActionsFromContent;

    protected static string $resource = FormResource::class;

    /**
     * Embed tokens are managed on the Embed tab after the form is saved.
     *
     * @return array<class-string>
     */
    public function getRelationManagers(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return FormResource::mutateSchemaBeforeFill($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return FormResource::mutateSchemaBeforeSave($data);
    }
}
