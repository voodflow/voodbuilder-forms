<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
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
use Voodflow\Vforms\Enums\DataSourceDriver;
use Voodflow\Vforms\Filament\Resources\FormDataSourceResource\Pages\CreateFormDataSource;
use Voodflow\Vforms\Filament\Resources\FormDataSourceResource\Pages\EditFormDataSource;
use Voodflow\Vforms\Filament\Resources\FormDataSourceResource\Pages\ListFormDataSources;
use Voodflow\Vforms\Models\FormDataSource;
use Voodflow\Vforms\Support\DataSources\Drivers\EloquentDataSourceDriver;
use Voodflow\Vforms\Support\DataSources\LookupMatch;
use Voodflow\Vforms\Support\DataSources\ModelIntegrationCatalog;
use Voodflow\Vforms\Support\FormsNavigation;

class FormDataSourceResource extends Resource
{
    protected static ?string $model = FormDataSource::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'vforms/data-sources';

    public static function getNavigationGroup(): ?string
    {
        return FormsNavigation::group();
    }

    public static function getNavigationLabel(): string
    {
        return __('vforms::forms.navigation.data_sources');
    }

    public static function getModelLabel(): string
    {
        return __('vforms::forms.model.data_source');
    }

    public static function getPluralModelLabel(): string
    {
        return __('vforms::forms.model.data_sources');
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
                TextInput::make('config.query_param')->label('Search query param')->default('q')
                    ->helperText('Sent to the API for typeahead. Prefer remote filtering for large catalogs.'),
                TextInput::make('config.value_param')->label('Exact value param'),
                Select::make('config.lookup_key')
                    ->label(__('vforms::forms.data_sources.lookup_key'))
                    ->helperText(__('vforms::forms.data_sources.lookup_key_help_http'))
                    ->options(function (Get $get): array {
                        $paths = $get('config.meta_paths');
                        $keys = is_array($paths) ? array_map('strval', array_keys($paths)) : [];

                        return LookupMatch::selectOptions(
                            $keys,
                            __('vforms::forms.data_sources.lookup_key_value'),
                        );
                    })
                    ->default(LookupMatch::VALUE)
                    ->native(false)
                    ->live(),
                TextInput::make('config.response_path')->label('Response path (dot)')->placeholder('data'),
                TextInput::make('config.value_path')->default('value'),
                TextInput::make('config.label_path')->default('label'),
                TextInput::make('config.min_query_length')->label('Min query length')->numeric()->default(2)
                    ->helperText('Typeahead waits for this many characters before calling the API.'),
                Toggle::make('config.local_filter')->label('Local filter fallback')->default(true)
                    ->helperText('If the API ignores the search param, filter label/value/meta in PHP (capped). Disable when the remote API already filters.'),
                KeyValue::make('config.headers')->label('Headers'),
                KeyValue::make('config.meta_paths')->label('Meta paths (key → response path)')->live(),
            ]),
            Section::make(__('vforms::forms.data_sources.model_integration.section'))
                ->description(__('vforms::forms.data_sources.model_integration.description'))
                ->visible(fn (Get $get): bool => $get('driver') === DataSourceDriver::Eloquent->value)
                ->schema([
                    Select::make('config.model_integration_id')
                        ->label(__('vforms::forms.data_sources.model_integration.field'))
                        ->options(fn (): array => ModelIntegrationCatalog::options())
                        ->getOptionLabelUsing(fn ($value): ?string => ModelIntegrationCatalog::find($value)?->name)
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->required()
                        ->live()
                        ->helperText(__('vforms::forms.data_sources.model_integration.helper'))
                        ->columnSpanFull(),
                    Select::make('config.lookup_key')
                        ->label(__('vforms::forms.data_sources.lookup_key'))
                        ->helperText(__('vforms::forms.data_sources.lookup_key_help_eloquent'))
                        ->options(function (Get $get): array {
                            $id = $get('config.model_integration_id');
                            $keys = [];
                            if ($id !== null && $id !== '') {
                                $integration = ModelIntegrationCatalog::find($id);
                                if ($integration !== null) {
                                    $driver = new EloquentDataSourceDriver;
                                    $keys = $driver->suggestMetaKeys([
                                        'model_integration_id' => $id,
                                    ]);
                                }
                            }

                            return LookupMatch::selectOptions(
                                array_values(array_unique(['label', ...$keys])),
                                __('vforms::forms.data_sources.lookup_key_value'),
                            );
                        })
                        ->default(LookupMatch::VALUE)
                        ->native(false)
                        ->columnSpanFull(),
                ]),
            Section::make(__('vforms::forms.data_sources.static.section'))
                ->description(__('vforms::forms.data_sources.static.description'))
                ->visible(fn (Get $get): bool => $get('driver') === DataSourceDriver::Static->value)
                ->schema([
                    Select::make('config.lookup_key')
                        ->label(__('vforms::forms.data_sources.lookup_key'))
                        ->helperText(__('vforms::forms.data_sources.lookup_key_help_static'))
                        ->options(function (Get $get): array {
                            $rows = $get('config.rows');
                            $keys = [];
                            if (is_array($rows)) {
                                foreach ($rows as $row) {
                                    if (! is_array($row)) {
                                        continue;
                                    }
                                    $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];
                                    foreach (array_keys($meta) as $key) {
                                        $keys[(string) $key] = true;
                                    }
                                }
                            }

                            return LookupMatch::selectOptions(
                                array_keys($keys),
                                __('vforms::forms.data_sources.lookup_key_value'),
                            );
                        })
                        ->default(LookupMatch::VALUE)
                        ->native(false)
                        ->live()
                        ->columnSpanFull(),
                    Repeater::make('config.rows')
                        ->label(__('vforms::forms.data_sources.static.rows'))
                        ->default([])
                        ->reorderable()
                        ->collapsible()
                        ->live()
                        ->schema([
                            TextInput::make('value')->label(__('vforms::forms.data_sources.static.value'))->required(),
                            TextInput::make('label')->label(__('vforms::forms.data_sources.static.label'))->required(),
                            KeyValue::make('meta')->label(__('vforms::forms.data_sources.static.meta'))->live(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
            Section::make('Callback')->visible(fn (Get $get): bool => $get('driver') === DataSourceDriver::Callback->value)->schema([
                TextInput::make('config.callback')->label('Callback key')->helperText('Registered in config vforms.callbacks'),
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
