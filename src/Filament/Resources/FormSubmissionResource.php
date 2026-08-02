<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Filament\Resources;

use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Actions\ViewAction;
use Voodflow\VoodbuilderForms\Enums\SubmissionStatus;
use Voodflow\VoodbuilderForms\Filament\Resources\FormSubmissionResource\Pages\ListFormSubmissions;
use Voodflow\VoodbuilderForms\Filament\Resources\FormSubmissionResource\Pages\ViewFormSubmission;
use Voodflow\VoodbuilderForms\Models\BuilderFormSubmission;
use Voodflow\VoodbuilderForms\Support\FormsNavigation;

class FormSubmissionResource extends Resource
{
    protected static ?string $model = BuilderFormSubmission::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox-stack';

    protected static ?int $navigationSort = 7;

    protected static ?string $slug = 'voodbuilder/form-submissions';

    public static function getNavigationGroup(): ?string
    {
        return FormsNavigation::group();
    }

    public static function getNavigationLabel(): string
    {
        return __('voodbuilder-forms::forms.navigation.submissions');
    }

    public static function getModelLabel(): string
    {
        return __('voodbuilder-forms::forms.model.submission');
    }

    public static function getPluralModelLabel(): string
    {
        return __('voodbuilder-forms::forms.model.submissions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextEntry::make('form.name')->label('Form'),
                TextEntry::make('status')->badge(),
                TextEntry::make('created_at')->dateTime(),
                TextEntry::make('page_path'),
                TextEntry::make('payload')
                    ->formatStateUsing(fn ($state): string => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')
                    ->columnSpanFull(),
                TextEntry::make('resolved')
                    ->formatStateUsing(fn ($state): string => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')
                    ->columnSpanFull(),
                TextEntry::make('check_log')
                    ->formatStateUsing(fn ($state): string => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('form.name')->searchable()->sortable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('page_path')->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(SubmissionStatus::options()),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormSubmissions::route('/'),
            'view' => ViewFormSubmission::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
