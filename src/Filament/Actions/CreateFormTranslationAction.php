<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormPublicLocale;
use Voodflow\Vforms\Support\FormsLang;
use Voodflow\Vforms\Support\FormTranslation;

final class CreateFormTranslationAction
{
    public static function make(): Action
    {
        return Action::make('createFormTranslation')
            ->label(FormsLang::get('actions.translate_form', 'Create translation'))
            ->icon('heroicon-o-language')
            ->color('gray')
            ->visible(fn (Form $record): bool => FormTranslation::localizationEnabled()
                && FormTranslation::availableTargetLocales($record) !== [])
            ->tooltip(FormsLang::get('translation.tooltip', 'Duplicate this form for another language'))
            ->modalHeading(FormsLang::get('translation.modal_heading', 'Create form translation'))
            ->modalDescription(FormsLang::get(
                'translation.modal_description',
                'A draft copy will be created with the same fields and settings. Update labels and copy for the target language.',
            ))
            ->schema(fn (Form $record): array => [
                Select::make('locale')
                    ->label(FormsLang::get('fields.target_language', 'Target language'))
                    ->options(fn (): array => FormTranslation::availableTargetLocales($record))
                    ->required()
                    ->native(false),
            ])
            ->action(function (Form $record, array $data, Action $action): void {
                $translation = FormTranslation::createFrom($record, (string) $data['locale']);

                Notification::make()
                    ->title(FormsLang::get('notifications.translation_created', 'Translation created'))
                    ->body(FormsLang::get('notifications.translation_created_body', 'Edit the :locale version and enable when ready.', [
                        'locale' => FormPublicLocale::options()[$translation->locale] ?? $translation->locale,
                    ]))
                    ->success()
                    ->send();

                $action->redirect(FormResource::getUrl('edit', ['record' => $translation]));
            });
    }
}
