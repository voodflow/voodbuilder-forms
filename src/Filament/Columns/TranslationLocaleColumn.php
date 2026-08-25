<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Columns;

use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormsLang;
use Voodflow\Vforms\Support\FormTranslation;
use Voodflow\Vforms\Support\FormTranslationGroupDeletion;

final class TranslationLocaleColumn
{
    /**
     * @param  class-string<resource>  $resourceClass
     */
    public static function make(string $resourceClass): TextColumn
    {
        return TextColumn::make('locale')
            ->label(FormsLang::get('fields.translations', 'Translations'))
            ->badge()
            ->state(fn (Form $record): array => $record->translationLocaleCodes())
            ->color(fn (string $state, Form $record): string => strtolower($state) === (string) $record->locale
                ? 'primary'
                : 'gray')
            ->url(function (Form $record, string $state) use ($resourceClass): string {
                $locale = strtolower($state);

                $member = FormTranslationGroupDeletion::groupMembers($record)
                    ->first(fn (Form $translation): bool => $translation->locale === $locale);

                return $resourceClass::getUrl('edit', ['record' => $member ?? $record]);
            })
            ->tooltip(function (Form $record): ?string {
                if (blank($record->translation_group_id)) {
                    return null;
                }

                $labels = FormTranslationGroupDeletion::groupMembers($record)
                    ->map(fn (Form $translation): string => FormTranslationGroupDeletion::localeLabel($translation))
                    ->implode(', ');

                return $labels !== '' ? $labels : null;
            })
            ->visible(fn (): bool => FormTranslation::localizationEnabled());
    }
}
