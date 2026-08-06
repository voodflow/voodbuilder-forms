<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Concerns;

use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Voodflow\Vforms\Support\FormPublicLocale;
use Voodflow\Vforms\Support\FormsLang;
use Voodflow\Vforms\Support\FormTranslation;
use Voodflow\Vforms\Support\FormTranslationGroupQuery;

trait ListsCanonicalTranslationGroups
{
    public static function getNavigationBadge(): ?string
    {
        return (string) FormTranslationGroupQuery::count(static::getModel()::query());
    }

    protected static function translationLocaleFilter(): SelectFilter
    {
        return SelectFilter::make('locale')
            ->label(FormsLang::get('fields.language', 'Language'))
            ->options(fn (): array => FormPublicLocale::options())
            ->query(function (Builder $query, array $data): void {
                $locale = $data['value'] ?? null;

                if (! is_string($locale) || $locale === '') {
                    return;
                }

                FormTranslationGroupQuery::whereGroupHasLocale($query, $locale);
            })
            ->hidden(fn (): bool => ! FormTranslation::localizationEnabled());
    }
}
