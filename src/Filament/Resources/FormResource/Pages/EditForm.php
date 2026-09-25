<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Voodflow\Vforms\Filament\Actions\CreateFormTranslationAction;
use Voodflow\Vforms\Filament\Actions\DeleteFormTranslationsAction;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Support\FormsLang;

class EditForm extends EditRecord
{
    use CachesBuilderPreview;
    use EvaluatesRulePreview;
    use SpacesFormActionsFromContent;

    protected static string $resource = FormResource::class;

    public function getTitle(): string | Htmlable
    {
        $name = trim((string) ($this->getRecordTitle() ?: ''));

        return $name !== ''
            ? $name
            : FormsLang::get('pages.edit.title', 'Edit form');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateFormTranslationAction::make(),
            DeleteFormTranslationsAction::make(),
            DeleteAction::make(),
        ];
    }

    /**
     * Embed tokens live in the form “Embed” tab (Livewire), not below Save.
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
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return FormResource::mutateSchemaBeforeSave($data);
    }
}
