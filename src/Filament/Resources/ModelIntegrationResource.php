<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Voodflow\Vforms\Filament\Resources\ModelIntegrationResource\Pages\CreateModelIntegration;
use Voodflow\Vforms\Filament\Resources\ModelIntegrationResource\Pages\EditModelIntegration;
use Voodflow\Vforms\Filament\Resources\ModelIntegrationResource\Pages\ListModelIntegrations;
use Voodflow\Vforms\Models\ModelIntegration;
use Voodflow\Vforms\Support\FormsNavigation;
use Voodflow\Vforms\Support\ModelIntegrations\ModelAnalyzer;

class ModelIntegrationResource extends Resource
{
    protected static ?string $model = ModelIntegration::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-link';

    protected static ?int $navigationSort = 7;

    protected static ?string $slug = 'vforms/model-integrations';

    public static function getNavigationGroup(): ?string
    {
        return FormsNavigation::group();
    }

    public static function getNavigationLabel(): string
    {
        return __('vforms::forms.navigation.model_integrations');
    }

    public static function getModelLabel(): string
    {
        return __('vforms::forms.model.model_integration');
    }

    public static function getPluralModelLabel(): string
    {
        return __('vforms::forms.model.model_integrations');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(12)
            ->components([
                Group::make([
                    Section::make(__('vforms::forms.model_integrations.sections.details'))
                        ->icon('heroicon-o-cube')
                        ->compact()
                        ->schema([
                            TextInput::make('name')
                                ->label(__('vforms::forms.fields.name'))
                                ->required(),
                            Select::make('model_class')
                                ->label(__('vforms::forms.model_integrations.fields.model_class'))
                                ->required()
                                ->unique(ModelIntegration::class, 'model_class', ignoreRecord: true)
                                ->searchable()
                                ->preload()
                                ->native(false)
                                ->options(fn (): array => ModelAnalyzer::discoverModelOptions())
                                ->getSearchResultsUsing(fn (string $search): array => ModelAnalyzer::discoverModelOptions($search))
                                ->getOptionLabelUsing(fn (?string $value): ?string => $value
                                    ? class_basename($value) . ' (' . $value . ')'
                                    : null)
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set, Get $get): void {
                                    $set('fields', [
                                        'essential' => [],
                                        'relations' => [],
                                    ]);

                                    if (! $get('model_alias') && is_string($state) && $state !== '') {
                                        $set('model_alias', Str::camel(class_basename($state)));
                                    }
                                }),
                            TextInput::make('model_alias')
                                ->label(__('vforms::forms.model_integrations.fields.model_alias'))
                                ->helperText(__('vforms::forms.model_integrations.helpers.model_alias')),
                        ]),
                ])->columnSpan(4),
                Group::make([
                    Tabs::make('fields_tabs')
                        ->persistTabInQueryString('mi-tab')
                        ->tabs([
                            Tab::make(__('vforms::forms.model_integrations.fields.essential_fields'))
                                ->icon('heroicon-o-list-bullet')
                                ->schema([
                                    CheckboxList::make('fields.essential')
                                        ->label(__('vforms::forms.model_integrations.fields.essential_fields'))
                                        ->options(fn (Get $get): array => ModelAnalyzer::analyze(self::resolveModelClass($get))['fields'])
                                        ->columns(3)
                                        ->searchable()
                                        ->bulkToggleable(),
                                ]),
                            Tab::make(__('vforms::forms.model_integrations.fields.relations'))
                                ->icon('heroicon-o-circle-stack')
                                ->schema([
                                    Repeater::make('fields.relations')
                                        ->label(__('vforms::forms.model_integrations.fields.relations'))
                                        ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                                        ->schema([
                                            Select::make('name')
                                                ->label(__('vforms::forms.model_integrations.fields.relation_name'))
                                                ->options(function (Get $get): array {
                                                    $options = [];
                                                    foreach (ModelAnalyzer::analyze(self::resolveModelClass($get))['relations'] as $name => $related) {
                                                        $options[$name] = Str::headline($name) . ' (' . class_basename($related) . ')';
                                                    }

                                                    return $options;
                                                })
                                                ->searchable()
                                                ->preload()
                                                ->native(false)
                                                ->live()
                                                ->required()
                                                ->afterStateUpdated(function ($state, callable $set, Get $get): void {
                                                    $related = ModelAnalyzer::relatedClass(self::resolveModelClass($get), is_string($state) ? $state : null);
                                                    $set('related_class', $related);
                                                    $set('fields', []);
                                                    $set('nested_relations', []);
                                                    if (blank($get('alias')) && is_string($state)) {
                                                        $set('alias', Str::camel($state));
                                                    }
                                                }),
                                            Hidden::make('related_class'),
                                            TextInput::make('alias')
                                                ->label(__('vforms::forms.model_integrations.fields.relation_alias')),
                                            CheckboxList::make('fields')
                                                ->label(__('vforms::forms.model_integrations.fields.relation_fields'))
                                                ->options(fn (Get $get): array => ModelAnalyzer::analyze(
                                                    (string) ($get('related_class') ?: '')
                                                )['fields'])
                                                ->columns(3)
                                                ->searchable()
                                                ->bulkToggleable()
                                                ->columnSpanFull(),
                                            Repeater::make('nested_relations')
                                                ->label(__('vforms::forms.model_integrations.fields.nested_relations'))
                                                ->helperText(__('vforms::forms.model_integrations.helpers.nested_relations'))
                                                ->itemLabel(fn (array $state): ?string => ($state['relation'] ?? '') . ' → ' . implode(', ', $state['fields'] ?? []))
                                                ->schema([
                                                    Select::make('relation')
                                                        ->label(__('vforms::forms.model_integrations.fields.expand_relation'))
                                                        ->options(function (Get $get): array {
                                                            $related = (string) ($get('../../related_class') ?: $get('../related_class') ?: '');
                                                            $options = [];
                                                            foreach (ModelAnalyzer::analyze($related)['relations'] as $name => $class) {
                                                                $options[$name] = Str::headline($name) . ' (' . class_basename($class) . ')';
                                                            }

                                                            return $options;
                                                        })
                                                        ->searchable()
                                                        ->native(false)
                                                        ->live()
                                                        ->required(),
                                                    CheckboxList::make('fields')
                                                        ->label(__('vforms::forms.model_integrations.fields.fields_to_load'))
                                                        ->options(function (Get $get): array {
                                                            $parentRelated = (string) ($get('../../related_class') ?: $get('../related_class') ?: '');
                                                            $nested = (string) ($get('relation') ?: '');

                                                            return ModelAnalyzer::analyze(
                                                                ModelAnalyzer::relatedClass($parentRelated, $nested)
                                                            )['fields'];
                                                        })
                                                        ->columns(3)
                                                        ->searchable()
                                                        ->bulkToggleable(),
                                                ])
                                                ->default([])
                                                ->collapsed()
                                                ->columnSpanFull(),
                                        ])
                                        ->columns(2)
                                        ->default([])
                                        ->collapsed()
                                        ->addActionLabel(__('vforms::forms.model_integrations.actions.add_relation')),
                                ]),
                        ]),
                ])->columnSpan(8),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('model_class')->copyable()->wrap()->sortable(),
                TextColumn::make('model_alias')->placeholder('—'),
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
            'index' => ListModelIntegrations::route('/'),
            'create' => CreateModelIntegration::route('/create'),
            'edit' => EditModelIntegration::route('/{record}/edit'),
        ];
    }

    protected static function resolveModelClass(Get $get): ?string
    {
        foreach (['model_class', '../model_class', '../../model_class', '../../../model_class'] as $path) {
            $value = $get($path);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
