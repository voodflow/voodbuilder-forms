<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\FillForm;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormsLang;
use Voodflow\Vforms\Support\FormsNavigation;
use Voodflow\Vforms\Support\VformsAuthorization;

class FillForms extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?int $navigationSort = 8;

    protected static ?string $slug = 'vforms/fill';

    protected string $view = 'vforms::filament.pages.fill-forms';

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

    public static function canAccess(): bool
    {
        return VformsAuthorization::allows(auth()->user(), 'ViewAny:Form');
    }

    public static function shouldRegisterNavigation(): bool
    {
        if (! static::canAccess()) {
            return false;
        }

        try {
            return self::fillableQuery()->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return Builder<Form>
     */
    public static function fillableQuery(): Builder
    {
        return Form::query()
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
                    ->url(fn (Form $record): string => FillForm::getUrl(['record' => $record])),
            ])
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25);
    }
}
