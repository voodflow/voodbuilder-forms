<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Voodflow\VoodbuilderForms\Filament\Resources\FormResource\Pages\FillForm;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Support\FormsLang;
use Voodflow\VoodbuilderForms\Support\FormsNavigation;

class FillForms extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?int $navigationSort = 8;

    protected static ?string $slug = 'voodbuilder/fill-forms';

    protected string $view = 'voodbuilder-forms::filament.pages.fill-forms';

    public static function getNavigationGroup(): ?string
    {
        return FormsNavigation::group();
    }

    public static function getNavigationLabel(): string
    {
        return FormsLang::get('navigation.fill', 'Fill forms');
    }

    public function getTitle(): string
    {
        return FormsLang::get('fill.title', 'Fill forms');
    }

    public static function shouldRegisterNavigation(): bool
    {
        try {
            return self::fillableQuery()->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return Builder<BuilderForm>
     */
    public static function fillableQuery(): Builder
    {
        return BuilderForm::query()
            ->where('enabled', true)
            ->where(function (Builder $q): void {
                $q->where('schema->settings->fillable_in_admin', true)
                    ->orWhere('schema->settings->fillable_in_admin', 1)
                    ->orWhere('schema->settings->fillable_in_admin', 'true');
            })
            ->orderBy('name');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(self::fillableQuery())
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->searchable(),
                TextColumn::make('description')->limit(80)->wrap()->placeholder('—'),
            ])
            ->recordActions([
                Action::make('fill')
                    ->label(FormsLang::get('fill.open', 'Fill'))
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (BuilderForm $record): string => FillForm::getUrl(['record' => $record])),
            ])
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25);
    }
}
