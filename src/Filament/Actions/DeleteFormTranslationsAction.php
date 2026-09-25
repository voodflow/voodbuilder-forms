<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormsLang;
use Voodflow\Vforms\Support\FormTranslation;
use Voodflow\Vforms\Support\FormTranslationGroupDeletion;

final class DeleteFormTranslationsAction
{
    public static function make(bool $fromTable = false): Action
    {
        return Action::make('deleteFormTranslations')
            ->label(FormsLang::get('actions.delete_translations', 'Delete translations'))
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->visible(fn (Form $record): bool => FormTranslation::localizationEnabled()
                && FormTranslationGroupDeletion::hasDeletableTranslations($record))
            ->modalHeading(FormsLang::get('translation.delete_translations_heading', 'Delete translations'))
            ->modalDescription(FormsLang::get(
                'translation.delete_translations_modal_description',
                'Select which translations to remove. The canonical row in the group is always kept.',
            ))
            ->modalSubmitActionLabel(FormsLang::get('actions.delete_translations', 'Delete translations'))
            ->schema(fn (Form $record): array => [
                Placeholder::make('canonical_notice')
                    ->hiddenLabel()
                    ->content(fn (): string => FormsLang::get('translation.canonical_kept_notice', 'Original kept: :locale — :name', [
                        'locale' => FormTranslationGroupDeletion::localeLabel(
                            FormTranslationGroupDeletion::canonicalMember($record)
                        ),
                        'name' => FormTranslationGroupDeletion::canonicalMember($record)->name,
                    ])),
                CheckboxList::make('translation_ids')
                    ->label(FormsLang::get('fields.translations_to_delete', 'Translations to delete'))
                    ->options(fn (): array => FormTranslationGroupDeletion::selectableOptions(
                        $record,
                        fn (Form $member): string => $member->name . ' (' . FormTranslationGroupDeletion::localeLabel($member) . ')',
                    ))
                    ->required()
                    ->columns(1),
            ])
            ->action(function (Form $record, array $data, Action $action) use ($fromTable): void {
                $members = FormTranslationGroupDeletion::deletableMembers($record);
                $selectedIds = array_map(
                    static fn (mixed $id): string => (string) $id,
                    $data['translation_ids'] ?? [],
                );

                if ($selectedIds === []) {
                    Notification::make()
                        ->danger()
                        ->title(FormsLang::get(
                            'notifications.translations_delete_none_selected',
                            'Select at least one translation to delete.',
                        ))
                        ->send();

                    return;
                }

                $deleted = FormTranslationGroupDeletion::deleteByIds($selectedIds);

                Notification::make()
                    ->success()
                    ->title(FormsLang::get('notifications.translations_deleted', 'Translations deleted'))
                    ->body(FormsLang::get('notifications.translations_deleted_body', ':count translation(s) removed: :list', [
                        'count' => count($deleted),
                        'list' => FormTranslationGroupDeletion::localeList(
                            $members->filter(fn (Form $member): bool => in_array((string) $member->getKey(), $deleted, true))
                        ),
                    ]))
                    ->send();

                if ($fromTable || ! in_array((string) $record->getKey(), $deleted, true)) {
                    return;
                }

                $action->redirect(FormResource::getUrl('edit', [
                    'record' => FormTranslationGroupDeletion::canonicalMember($record),
                ]));
            });
    }
}
