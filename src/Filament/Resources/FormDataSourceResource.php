<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Filament\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Voodflow\VoodbuilderForms\Enums\DataSourceDriver;
use Voodflow\VoodbuilderForms\Filament\Resources\FormDataSourceResource\Pages\CreateFormDataSource;
use Voodflow\VoodbuilderForms\Filament\Resources\FormDataSourceResource\Pages\EditFormDataSource;
use Voodflow\VoodbuilderForms\Filament\Resources\FormDataSourceResource\Pages\ListFormDataSources;
use Voodflow\VoodbuilderForms\Models\BuilderFormDataSource;
use Voodflow\VoodbuilderForms\Support\FormsNavigation;

class FormDataSourceResource extends Resource
{
    protected static ?string $model = BuilderFormDataSource::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'voodbuilder/form-data-sources';

    public static function getNavigationGroup(): ?string
    {
        return FormsNavigation::group();
    }

    public static function getNavigationLabel(): string
    {
        return __('voodbuilder-forms::forms.navigation.data_sources');
    }

    public static function getModelLabel(): string
    {
        return __('voodbuilder-forms::forms.model.data_source');
    }

    public static function getPluralModelLabel(): string
    {
        return __('voodbuilder-forms::forms.model.data_sources');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(12)->schema([
                TextInput::make('name')->required()->live(onBlur: true)
                    ->afterStateUpdated(fn (?string $state, callable $set, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null)
                    ->columnSpan(5),
                TextInput::make('slug')->required()->unique(ignoreRecord: true)->columnSpan(4),
                Toggle::make('enabled')->default(true)->inline(false)->columnSpan(3),
                Select::make('driver')
                    ->options(DataSourceDriver::options())
                    ->required()
                    ->live()
                    ->native(false)
                    ->columnSpan(4),
                Textarea::make('description')->rows(2)->columnSpanFull(),
            ]),
            Section::make('HTTP')->visible(fn (Get $get): bool => $get('driver') === DataSourceDriver::Http->value)->schema([
                TextInput::make('config.url')->label('URL')->required(),
                Select::make('config.method')->options(['GET' => 'GET', 'POST' => 'POST'])->default('GET')->native(false),
                TextInput::make('config.query_param')->label('Search query param')->default('q'),
                TextInput::make('config.value_param')->label('Exact value param'),
                TextInput::make('config.response_path')->label('Response path (dot)')->placeholder('data'),
                TextInput::make('config.value_path')->default('value'),
                TextInput::make('config.label_path')->default('label'),
                KeyValue::make('config.headers')->label('Headers'),
                KeyValue::make('config.meta_paths')->label('Meta paths (key → response path)'),
            ]),
            Section::make('Eloquent')->visible(fn (Get $get): bool => $get('driver') === DataSourceDriver::Eloquent->value)->schema([
                TextInput::make('config.model')->label('Model FQCN')->helperText('Must be allow-listed in config voodbuilder-forms.eloquent_allowlist'),
                TextInput::make('config.value_column')->default('id'),
                TextInput::make('config.label_column')->default('name'),
                TextInput::make('config.search_columns')->helperText('Comma-separated')->dehydrated(false),
                KeyValue::make('config.meta_columns')->label('Meta columns'),
                KeyValue::make('config.filters')->label('Static filters'),
            ]),
            Section::make('Callback')->visible(fn (Get $get): bool => $get('driver') === DataSourceDriver::Callback->value)->schema([
                TextInput::make('config.callback')->label('Callback key')->helperText('Registered in config voodbuilder-forms.callbacks'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->copyable(),
                TextColumn::make('driver')->badge(),
                IconColumn::make('enabled')->boolean(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormDataSources::route('/'),
            'create' => CreateFormDataSource::route('/create'),
            'edit' => EditFormDataSource::route('/{record}/edit'),
        ];
    }
}
