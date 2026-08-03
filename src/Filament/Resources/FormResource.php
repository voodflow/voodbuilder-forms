<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire as SchemaLivewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Voodflow\Vforms\Enums\CheckTrigger;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\CreateForm;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\EditForm;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\FillForm;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\ListForms;
use Voodflow\Vforms\Filament\Resources\FormResource\RelationManagers\EmbedTokensRelationManager;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormDataSource;
use Voodflow\Vforms\Support\CheckTokenSuggestions;
use Voodflow\Vforms\Support\Comparison;
use Voodflow\Vforms\Support\DataSources\DataSourceManager;
use Voodflow\Vforms\Support\EmbedOriginAllowlist;
use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;
use Voodflow\Vforms\Support\FormAccessControl;
use Voodflow\Vforms\Support\FormAvailability;
use Voodflow\Vforms\Support\FormComposableArchitecture;
use Voodflow\Vforms\Support\FormPublicUrls;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\FormsLang;
use Voodflow\Vforms\Support\FormsNavigation;
use Voodflow\Vforms\Support\FormStudioOverview;
use Voodflow\Vforms\Support\VoodbuilderIntegration;
use Voodflow\Vforms\Support\VoodflowIntegration;

class FormResource extends Resource
{
    protected static ?string $model = Form::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'vforms/forms';

    public static function getNavigationGroup(): ?string
    {
        return FormsNavigation::group();
    }

    public static function getNavigationLabel(): string
    {
        return __('vforms::forms.navigation.label');
    }

    public static function getModelLabel(): string
    {
        return __('vforms::forms.model.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('vforms::forms.model.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make('form_builder')
                    ->persistTabInQueryString('form-tab')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(FormsLang::get('tabs.overview', 'Overview'))
                            ->icon('heroicon-o-sparkles')
                            ->schema([
                                Placeholder::make('studio_overview')
                                    ->hiddenLabel()
                                    ->content(fn (?Form $record): HtmlString => FormStudioOverview::render($record))
                                    ->columnSpanFull(),
                            ]),
                        Tab::make(__('vforms::forms.tabs.general'))
                            ->icon('heroicon-o-adjustments-horizontal')
                            ->schema([
                                Grid::make(12)->schema([
                                    TextInput::make('name')
                                        ->label(__('vforms::forms.fields.name'))
                                        ->required()
                                        ->maxLength(120)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (?string $state, callable $set, ?string $old, ?string $operation): void {
                                            if ($operation === 'create') {
                                                $set('slug', Str::slug((string) $state));
                                            }
                                        })
                                        ->columnSpan(6),
                                    TextInput::make('slug')
                                        ->label(__('vforms::forms.fields.slug'))
                                        ->required()
                                        ->maxLength(120)
                                        ->unique(ignoreRecord: true)
                                        ->columnSpan(4),
                                    Toggle::make('enabled')
                                        ->label(__('vforms::forms.fields.enabled'))
                                        ->helperText(FormsLang::get('fields.enabled_help', 'Form is active and accepting submissions.'))
                                        ->default(true)
                                        ->inline(false)
                                        ->columnSpan(2),
                                    Textarea::make('description')
                                        ->label(__('vforms::forms.fields.description'))
                                        ->rows(2)
                                        ->columnSpanFull(),
                                    Toggle::make('schema.settings.available_in_editor')
                                        ->label(fn (): string => VoodbuilderIntegration::enabled()
                                            ? FormsLang::get('fields.available_in_editor', 'Available in page editor / front')
                                            : FormsLang::get('fields.available_on_front', 'Available on public front'))
                                        ->helperText(fn (): string => VoodbuilderIntegration::enabled()
                                            ? FormsLang::get('fields.available_in_editor_help', 'Off = backend only: hidden from page editor and blocked on the public form API.')
                                            : FormsLang::get('fields.available_on_front_help', 'Off = admin/backend only: blocked on the public form API.'))
                                        ->default(true)
                                        ->inline(false)
                                        ->columnSpan(6),
                                    Toggle::make('schema.settings.fillable_in_admin')
                                        ->label(FormsLang::get('fields.fillable_in_admin', 'Fillable in admin'))
                                        ->helperText(FormsLang::get('fields.fillable_in_admin_help', 'Staff can complete this form from Fill forms in the panel (same lookups and checks).'))
                                        ->default(false)
                                        ->inline(false)
                                        ->columnSpan(6),
                                    TextInput::make('workflow_id')
                                        ->label(__('vforms::forms.fields.workflow_id'))
                                        ->helperText(__('vforms::forms.fields.workflow_id_help'))
                                        ->visible(fn (): bool => VoodflowIntegration::enabled())
                                        ->columnSpan(6),
                                ]),
                            ]),
                        Tab::make(FormsLang::get('tabs.steps', 'Steps / tabs'))
                            ->icon('heroicon-o-rectangle-stack')
                            ->schema([
                                Select::make('schema.settings.navigation')
                                    ->label(FormsLang::get('fields.navigation', 'Navigation'))
                                    ->options(FormComposableArchitecture::navigationOptions())
                                    ->default(FormComposableArchitecture::NAV_NONE)
                                    ->live()
                                    ->native(false)
                                    ->helperText(FormsLang::get('fields.navigation_help', 'Create steps below, then assign each field to a step on the Fields tab.')),
                                Repeater::make('schema.steps')
                                    ->label(FormsLang::get('fields.steps', 'Steps / tabs'))
                                    ->helperText(FormsLang::get('fields.steps_help', 'Define wizard steps or tabs here. Field assignment happens on the Fields tab.'))
                                    ->default([])
                                    ->live()
                                    ->reorderable()
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? $state['id'] ?? null)
                                    ->schema([
                                        Grid::make(12)->schema([
                                            TextInput::make('label')
                                                ->required()
                                                ->maxLength(120)
                                                ->live(onBlur: true)
                                                ->afterStateUpdated(function (?string $state, callable $set, callable $get): void {
                                                    if (blank($get('id'))) {
                                                        $set('id', Str::slug((string) $state));
                                                    }
                                                })
                                                ->columnSpan(5),
                                            TextInput::make('id')
                                                ->required()
                                                ->maxLength(64)
                                                ->helperText(FormsLang::get('fields.step_id_help', 'Auto-filled from the label; edit only if you need a stable key.'))
                                                ->columnSpan(3),
                                            TextInput::make('description')
                                                ->columnSpan(4),
                                        ]),
                                    ])
                                    ->addActionLabel(FormsLang::get('actions.add_step', 'Add step'))
                                    ->visible(fn (Get $get): bool => in_array(
                                        (string) $get('schema.settings.navigation'),
                                        [FormComposableArchitecture::NAV_STEPS, FormComposableArchitecture::NAV_TABS],
                                        true,
                                    ))
                                    ->columnSpanFull(),
                            ]),
                        Tab::make(__('vforms::forms.tabs.fields'))
                            ->icon('heroicon-o-queue-list')
                            ->schema([
                                Repeater::make('schema.fields')
                                    ->label(__('vforms::forms.fields.fields'))
                                    ->default([])
                                    ->collapsed()
                                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? $state['name'] ?? null)
                                    ->schema([
                                        Grid::make(12)->schema([
                                            TextInput::make('name')->required()->maxLength(64)->columnSpan(3),
                                            TextInput::make('label')->required()->maxLength(120)->columnSpan(3),
                                            Select::make('type')
                                                ->options(fn (): array => app(FieldTypeRegistry::class)->options())
                                                ->required()
                                                ->live()
                                                ->native(false)
                                                ->afterStateUpdated(function (?string $state, callable $set, callable $get): void {
                                                    if ($state === 'verify') {
                                                        $set('dynamic_enabled', true);
                                                        $set('data_source_mode', 'lookup');
                                                    }

                                                    $modes = app(FieldTypeRegistry::class)->dataSourceModes((string) $state);
                                                    if ($modes === []) {
                                                        $set('data_source', null);
                                                        $set('data_source_mode', null);

                                                        return;
                                                    }

                                                    $current = $get('data_source_mode');
                                                    if (! is_string($current) || ! array_key_exists($current, $modes)) {
                                                        $set('data_source_mode', array_key_first($modes));
                                                    }
                                                })
                                                ->columnSpan(2),
                                            Toggle::make('required')
                                                ->label(FormsLang::get('fields.required', 'Required'))
                                                ->helperText(FormsLang::get('fields.required_help', 'Users must fill this field'))
                                                ->inline(false)
                                                ->columnSpan(2),
                                            Toggle::make('dynamic_enabled')
                                                ->label(FormsLang::get('fields.dynamic', 'Dynamic'))
                                                ->helperText(FormsLang::get('fields.dynamic_help', 'Data source, autofill map, and conditional visibility.'))
                                                ->dehydrated(false)
                                                ->live()
                                                ->default(false)
                                                ->afterStateHydrated(function (Toggle $component, mixed $state, callable $get): void {
                                                    $hasDynamic = filled($get('data_source'))
                                                        || (is_array($get('fill_map')) && $get('fill_map') !== [])
                                                        || (($get('visibility.mode') ?? 'always') !== 'always')
                                                        || filled($get('visibility.rules_summary'))
                                                        || (is_array($get('visibility.rules')) && $get('visibility.rules') !== [])
                                                        || $get('type') === 'verify';

                                                    $component->state($hasDynamic);
                                                })
                                                ->afterStateUpdated(function (?bool $state, callable $set): void {
                                                    if ($state) {
                                                        return;
                                                    }

                                                    $set('data_source', null);
                                                    $set('data_source_mode', null);
                                                    $set('fill_map', []);
                                                    $set('visibility.mode', 'always');
                                                    $set('visibility.rules', []);
                                                    $set('visibility.rules_summary', null);
                                                })
                                                ->visible(fn (callable $get): bool => $get('type') !== 'verify')
                                                ->columnSpan(2),
                                            Toggle::make('unique')
                                                ->label(FormsLang::get('fields.unique', 'Unique values only'))
                                                ->helperText(FormsLang::get('fields.unique_help', 'Prevent duplicate submissions with the same value for this field'))
                                                ->inline(false)
                                                ->default(false)
                                                ->visible(fn (Get $get): bool => self::fieldSupportsOptionalValidation($get('type')))
                                                ->columnSpan(3),
                                            TextInput::make('min_length')
                                                ->label(FormsLang::get('fields.min_length', 'Minimum length'))
                                                ->helperText(FormsLang::get('fields.min_length_help', 'Minimum number of characters'))
                                                ->numeric()
                                                ->minValue(1)
                                                ->placeholder('e.g. 3')
                                                ->visible(fn (Get $get): bool => self::fieldSupportsOptionalValidation($get('type')))
                                                ->columnSpan(3),
                                            TextInput::make('max_length')
                                                ->label(FormsLang::get('fields.max_length', 'Maximum length'))
                                                ->helperText(FormsLang::get('fields.max_length_help', 'Maximum number of characters'))
                                                ->numeric()
                                                ->minValue(1)
                                                ->placeholder('e.g. 255')
                                                ->visible(fn (Get $get): bool => self::fieldSupportsOptionalValidation($get('type')))
                                                ->columnSpan(3),
                                            Select::make('data_source')
                                                ->label('Data source')
                                                ->options(fn (): array => FormDataSource::query()->orderBy('name')->pluck('name', 'slug')->all())
                                                ->searchable()
                                                ->nullable()
                                                ->visible(fn (callable $get): bool => (
                                                    (bool) $get('dynamic_enabled') || $get('type') === 'verify'
                                                ) && filled($get('type'))
                                                    && app(FieldTypeRegistry::class)->supportsDataSource((string) $get('type')))
                                                ->columnSpan(3),
                                            Select::make('data_source_mode')
                                                ->options(fn (callable $get): array => app(FieldTypeRegistry::class)->dataSourceModes((string) $get('type')))
                                                ->nullable()
                                                ->native(false)
                                                ->visible(fn (callable $get): bool => (
                                                    (bool) $get('dynamic_enabled') || $get('type') === 'verify'
                                                ) && filled($get('type'))
                                                    && app(FieldTypeRegistry::class)->supportsDataSource((string) $get('type')))
                                                ->columnSpan(3),
                                            KeyValue::make('fill_map')
                                                ->label('Fill other fields (field → meta key)')
                                                ->helperText('After lookup/select, copy meta into other fields. Key = target field name, value = meta key from the data source.')
                                                ->visible(fn (callable $get): bool => (
                                                    (bool) $get('dynamic_enabled') || $get('type') === 'verify'
                                                ) && filled($get('data_source')))
                                                ->columnSpanFull(),
                                            TextInput::make('verify_label')
                                                ->label(FormsLang::get('fields.verify_label', 'Verify button label'))
                                                ->default(fn (callable $get): string => $get('type') === 'tags' ? '' : 'Check')
                                                ->helperText(FormsLang::get('fields.verify_label_tags_help', 'On tags: leave empty to skip the button (checks still run on selection).'))
                                                ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true))
                                                ->columnSpan(3),
                                            Toggle::make('verify_run_checks')
                                                ->label(FormsLang::get('fields.verify_run_checks', 'Run checks after verify'))
                                                ->default(true)
                                                ->inline(false)
                                                ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true)
                                                    && ($get('type') !== 'tags' || filled($get('verify_label'))))
                                                ->columnSpan(3),
                                            TextInput::make('verify_success_message')
                                                ->label(FormsLang::get('fields.verify_success_message', 'Verify success message'))
                                                ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true)
                                                    && ($get('type') !== 'tags' || filled($get('verify_label'))))
                                                ->columnSpan(6),
                                            TextInput::make('verify_error_message')
                                                ->label(FormsLang::get('fields.verify_error_message', 'Verify error message'))
                                                ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true)
                                                    && ($get('type') !== 'tags' || filled($get('verify_label'))))
                                                ->columnSpan(6),
                                            TextInput::make('source_field')
                                                ->label(FormsLang::get('fields.source_field', 'Source field (tags)'))
                                                ->helperText(FormsLang::get('fields.source_field_help', 'Name of the tags/multi field whose selected items to list.'))
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                                                ->columnSpan(3),
                                            TextInput::make('compare_left')
                                                ->label(FormsLang::get('fields.compare_left', 'Left value (token)'))
                                                ->helperText(FormsLang::get('fields.compare_left_help', 'e.g. {{resolved.student_matricola.meta.training_level}}'))
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                                                ->columnSpan(5),
                                            TextInput::make('compare_meta')
                                                ->label(FormsLang::get('fields.compare_meta', 'Item meta key'))
                                                ->default('required_level')
                                                ->helperText(FormsLang::get('fields.compare_meta_help', 'Meta key on each selected item (right side).'))
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                                                ->columnSpan(2),
                                            Select::make('operator')
                                                ->label(FormsLang::get('fields.comparison_operator', 'Operator'))
                                                ->options(fn (): array => Comparison::selectOptions())
                                                ->default('gte')
                                                ->native(false)
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                                                ->columnSpan(2),
                                            Select::make('display')
                                                ->label(FormsLang::get('fields.comparison_display', 'Display'))
                                                ->options([
                                                    'table' => 'Table (columns)',
                                                    'list' => 'List (full row text)',
                                                ])
                                                ->default('table')
                                                ->native(false)
                                                ->live()
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                                                ->columnSpan(2),
                                            TextInput::make('column_item')
                                                ->label('Column: item')
                                                ->default('Locale')
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                                                ->columnSpan(2),
                                            TextInput::make('column_meta')
                                                ->label('Column: meta')
                                                ->default('Livello richiesto')
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                                                ->columnSpan(2),
                                            TextInput::make('column_result')
                                                ->label('Column: result')
                                                ->default('Esito')
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                                                ->columnSpan(2),
                                            TextInput::make('result_pass')
                                                ->label(FormsLang::get('fields.result_pass', 'Result when pass'))
                                                ->default('può accedere')
                                                ->helperText('Tokens allowed. Used as the Esito cell in table mode.')
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                                                ->columnSpan(3),
                                            TextInput::make('result_fail')
                                                ->label(FormsLang::get('fields.result_fail', 'Result when fail'))
                                                ->default('non può accedere')
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                                                ->columnSpan(3),
                                            Textarea::make('row_pass')
                                                ->label(FormsLang::get('fields.row_pass', 'Full row when pass (list mode)'))
                                                ->rows(2)
                                                ->helperText(FormsLang::get('fields.row_pass_help', 'Tokens: {{item.label}}, {{item.meta.*}}, {{left}}, {{right}}'))
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'list')
                                                ->columnSpanFull(),
                                            Textarea::make('row_fail')
                                                ->label(FormsLang::get('fields.row_fail', 'Full row when fail (list mode)'))
                                                ->rows(2)
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'list')
                                                ->columnSpanFull(),
                                            TextInput::make('empty_text')
                                                ->label(FormsLang::get('fields.empty_text', 'Empty state text'))
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                                                ->columnSpanFull(),
                                            TextInput::make('placeholder')->columnSpan(3),
                                            TextInput::make('help')
                                                ->label(FormsLang::get('fields.help', 'Help / caption'))
                                                ->helperText(FormsLang::get('fields.help_help', 'Short didactic text under the field.'))
                                                ->columnSpan(3),
                                            Select::make('width')
                                                ->label(FormsLang::get('fields.width', 'Width'))
                                                ->options([
                                                    'full' => FormsLang::get('fields.width_full', 'Full row'),
                                                    'half' => FormsLang::get('fields.width_half', 'Half (2 per row)'),
                                                    'third' => FormsLang::get('fields.width_third', 'Third (3 per row)'),
                                                    'two_thirds' => FormsLang::get('fields.width_two_thirds', 'Two thirds'),
                                                ])
                                                ->default('full')
                                                ->native(false)
                                                ->helperText(FormsLang::get('fields.width_help', 'Use half + half to place fields side by side.'))
                                                ->columnSpan(2),
                                            Select::make('step')
                                                ->label(FormsLang::get('fields.step', 'Step / tab'))
                                                ->options(function (Get $get): array {
                                                    $steps = $get('../../steps');
                                                    if (! is_array($steps)) {
                                                        return ['' => FormsLang::get('fields.step_none', '— None —')];
                                                    }

                                                    $out = ['' => FormsLang::get('fields.step_none', '— None —')];
                                                    foreach ($steps as $step) {
                                                        if (! is_array($step) || blank($step['id'] ?? null)) {
                                                            continue;
                                                        }
                                                        $id = (string) $step['id'];
                                                        $out[$id] = (string) ($step['label'] ?? $id);
                                                    }

                                                    return $out;
                                                })
                                                ->searchable()
                                                ->nullable()
                                                ->native(false)
                                                ->helperText(FormsLang::get('fields.step_help', 'Pick a step defined on the Steps / tabs tab.'))
                                                ->visible(fn (Get $get): bool => in_array(
                                                    (string) $get('../../settings.navigation'),
                                                    [FormComposableArchitecture::NAV_STEPS, FormComposableArchitecture::NAV_TABS],
                                                    true,
                                                ) || filled($get('../../steps')))
                                                ->columnSpan(2),
                                            Select::make('visibility.mode')
                                                ->label(FormsLang::get('fields.visibility_mode', 'Visibility'))
                                                ->options([
                                                    'always' => 'Always',
                                                    'when' => 'When rules match',
                                                    'unless' => 'Unless rules match',
                                                ])
                                                ->default('always')
                                                ->live()
                                                ->native(false)
                                                ->visible(fn (callable $get): bool => (bool) $get('dynamic_enabled') || $get('type') === 'verify')
                                                ->columnSpan(3),
                                            TextInput::make('visibility.rules_summary')
                                                ->label(FormsLang::get('fields.visibility_rules', 'Visibility rules (JSON)'))
                                                ->helperText(FormsLang::get('fields.visibility_rules_help', 'Optional JSON array: [{"field":"resolved.email.meta.training_valid","operator":"is_false","value":null}] — also supports payload keys and {{tokens}}.'))
                                                ->formatStateUsing(function (mixed $state, callable $get): string {
                                                    $rules = $get('visibility.rules');
                                                    if (is_array($rules) && $rules !== []) {
                                                        return (string) (json_encode($rules, JSON_UNESCAPED_UNICODE) ?: '');
                                                    }

                                                    return is_string($state) ? $state : '';
                                                })
                                                ->dehydrateStateUsing(function (mixed $state, callable $set): mixed {
                                                    if (! is_string($state) || trim($state) === '') {
                                                        $set('visibility.rules', []);

                                                        return null;
                                                    }
                                                    $decoded = json_decode($state, true);
                                                    $set('visibility.rules', is_array($decoded) ? $decoded : []);

                                                    return null;
                                                })
                                                ->visible(fn (callable $get): bool => ((bool) $get('dynamic_enabled') || $get('type') === 'verify')
                                                    && in_array((string) ($get('visibility.mode') ?? 'always'), ['when', 'unless'], true))
                                                ->columnSpan(9),
                                        ]),
                                    ])
                                    ->addActionLabel(FormsLang::get('actions.add_field', 'Add field'))
                                    ->columnSpanFull(),
                                Repeater::make('schema.actions')
                                    ->label(FormsLang::get('fields.actions', 'Action buttons'))
                                    ->helperText(fn (): string => VoodflowIntegration::enabled()
                                        ? FormsLang::get('fields.actions_help_voodflow', 'Mid-form buttons. Runs checks then fires FormActionTriggered for Voodflow / host listeners.')
                                        : FormsLang::get('fields.actions_help', 'Mid-form buttons. Runs checks then fires FormActionTriggered for host listeners.'))
                                    ->default([])
                                    ->collapsed()
                                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? $state['id'] ?? null)
                                    ->schema([
                                        Grid::make(12)->schema([
                                            TextInput::make('id')->required()->maxLength(64)->columnSpan(3),
                                            TextInput::make('label')->required()->maxLength(120)->columnSpan(3),
                                            Select::make('check_trigger')
                                                ->options(CheckTrigger::options())
                                                ->default(CheckTrigger::OnChange->value)
                                                ->native(false)
                                                ->columnSpan(3),
                                            Toggle::make('dispatch_event')
                                                ->label(FormsLang::get('fields.action_dispatch', 'Dispatch FormActionTriggered'))
                                                ->helperText(fn (): string => VoodflowIntegration::enabled()
                                                    ? FormsLang::get('fields.action_dispatch_help_voodflow', 'Lets Voodflow or host listeners react.')
                                                    : FormsLang::get('fields.action_dispatch_help', 'Lets host listeners react. Forms does not run workflow logic.'))
                                                ->default(true)
                                                ->inline(false)
                                                ->columnSpan(3),
                                            TextInput::make('success_message')->columnSpan(6),
                                            TextInput::make('blocked_message')->columnSpan(6),
                                        ]),
                                    ])
                                    ->addActionLabel(FormsLang::get('actions.add_action', 'Add action button'))
                                    ->columnSpanFull(),
                            ]),
                        Tab::make(FormsLang::get('tabs.checks', 'Checks / gates'))
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                Repeater::make('schema.checks')
                                    ->label(FormsLang::get('fields.checks', 'Checks'))
                                    ->helperText(FormsLang::get('fields.checks_help', 'Use tokens like {{resolved.email.meta.access_level}} for mid-form gates.'))
                                    ->default([])
                                    ->collapsed()
                                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? $state['id'] ?? null)
                                    ->schema([
                                        Grid::make(12)->schema([
                                            TextInput::make('id')->required()->columnSpan(3),
                                            TextInput::make('label')->columnSpan(3),
                                            Select::make('when')
                                                ->options(CheckTrigger::options())
                                                ->default(CheckTrigger::OnSubmit->value)
                                                ->native(false)
                                                ->columnSpan(2),
                                            Select::make('logic')
                                                ->options(['and' => 'AND', 'or' => 'OR'])
                                                ->default('and')
                                                ->native(false)
                                                ->columnSpan(2),
                                            Select::make('on_fail')
                                                ->options(['block' => 'Block', 'warn' => 'Warn'])
                                                ->default('block')
                                                ->native(false)
                                                ->columnSpan(2),
                                            TextInput::make('message')->columnSpanFull(),
                                            TextInput::make('trigger_fields')
                                                ->helperText('Comma-separated field names for on_change')
                                                ->formatStateUsing(function (mixed $state): string {
                                                    if (is_array($state)) {
                                                        return implode(', ', $state);
                                                    }

                                                    return (string) ($state ?? '');
                                                })
                                                ->dehydrateStateUsing(function (mixed $state): array {
                                                    if (is_array($state)) {
                                                        return array_values($state);
                                                    }

                                                    return array_values(array_filter(array_map(
                                                        'trim',
                                                        explode(',', (string) $state),
                                                    ), static fn (string $v): bool => $v !== ''));
                                                })
                                                ->columnSpanFull(),
                                            Repeater::make('rules')
                                                ->schema([
                                                    TextInput::make('left')
                                                        ->label(FormsLang::get('fields.check_left', 'Left'))
                                                        ->required()
                                                        ->placeholder('{{resolved.student_matricola.meta.training_level}}')
                                                        ->helperText(FormsLang::get(
                                                            'fields.check_token_help',
                                                            'Tokens: {{fields.name}}, {{resolved.name.value}}, {{resolved.name.label}}, {{resolved.name.meta.key}}. Pick a suggestion or type a custom token.',
                                                        ))
                                                        ->datalist(fn (Get $get): array => self::checkOperandTokenSuggestions($get))
                                                        ->columnSpan(1),
                                                    Select::make('operator')
                                                        ->label(FormsLang::get('fields.check_operator', 'Operator'))
                                                        ->options(fn (mixed $state): array => Comparison::selectOptionsFor($state))
                                                        ->formatStateUsing(fn (mixed $state): ?string => filled($state)
                                                            ? Comparison::normalizeOperator($state)
                                                            : null)
                                                        ->dehydrateStateUsing(fn (mixed $state): ?string => filled($state)
                                                            ? Comparison::normalizeOperator($state)
                                                            : null)
                                                        ->default('gte')
                                                        ->required()
                                                        ->native(false)
                                                        ->live(),
                                                    TextInput::make('right')
                                                        ->label(FormsLang::get('fields.check_right', 'Right'))
                                                        ->placeholder('{{resolved.lab_id.meta.required_level}}')
                                                        ->helperText(FormsLang::get(
                                                            'fields.check_token_help',
                                                            'Tokens: {{fields.name}}, {{resolved.name.value}}, {{resolved.name.label}}, {{resolved.name.meta.key}}. Pick a suggestion or type a custom token.',
                                                        ))
                                                        ->datalist(fn (Get $get): array => self::checkOperandTokenSuggestions($get))
                                                        ->visible(fn (Get $get): bool => Comparison::requiresRightOperand($get('operator'))),
                                                ])
                                                ->columns(3)
                                                ->columnSpanFull(),
                                        ]),
                                    ])
                                    ->addActionLabel(FormsLang::get('actions.add_check', 'Add check'))
                                    ->columnSpanFull(),
                            ]),
                        Tab::make(FormsLang::get('tabs.access', 'Access'))
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                Section::make(FormsLang::get('sections.share_access', 'Share & Access'))
                                    ->description(FormsLang::get(
                                        'sections.share_access_help',
                                        'Configure form availability, submission rules, and the public URL.',
                                    ))
                                    ->schema([
                                        Grid::make(12)->schema([
                                            Toggle::make('enabled')
                                                ->label(FormsLang::get('fields.enabled', 'Active'))
                                                ->helperText(FormsLang::get('fields.enabled_help', 'Form is active and accepting submissions.'))
                                                ->inline(false)
                                                ->columnSpan(3),
                                            Toggle::make('schema.settings.availability.one_per_person')
                                                ->label(FormsLang::get('fields.one_per_person', 'One per person'))
                                                ->helperText(FormsLang::get('fields.one_per_person_help', 'When enabled, each signed-in person can only submit once.'))
                                                ->inline(false)
                                                ->default(false)
                                                ->columnSpan(3),
                                            DateTimePicker::make('schema.settings.availability.starts_at')
                                                ->label(FormsLang::get('fields.starts_at', 'Start date'))
                                                ->helperText(FormsLang::get('fields.starts_at_help', 'When form opens (optional).'))
                                                ->seconds(false)
                                                ->native(false)
                                                ->columnSpan(3),
                                            DateTimePicker::make('schema.settings.availability.ends_at')
                                                ->label(FormsLang::get('fields.ends_at', 'End date'))
                                                ->helperText(FormsLang::get('fields.ends_at_help', 'When form closes (optional).'))
                                                ->seconds(false)
                                                ->native(false)
                                                ->columnSpan(3),
                                            TextInput::make('schema.settings.availability.max_submissions')
                                                ->label(FormsLang::get('fields.max_submissions', 'Total capacity'))
                                                ->helperText(FormsLang::get('fields.max_submissions_help', 'Maximum total submissions across all users (blank = unlimited).'))
                                                ->numeric()
                                                ->minValue(1)
                                                ->columnSpan(4),
                                            Placeholder::make('share_form_url')
                                                ->label(FormsLang::get('fields.form_url', 'Form URL'))
                                                ->content(function (Get $get, ?Form $record): HtmlString {
                                                    $slug = trim((string) ($get('slug') ?: $record?->slug ?: ''));
                                                    if ($slug === '') {
                                                        return new HtmlString(
                                                            '<p class="text-sm text-gray-500">'
                                                            .e(FormsLang::get('fields.form_url_need_slug', 'Save a slug to see the public form URL.'))
                                                            .'</p>'
                                                        );
                                                    }

                                                    $probe = $record instanceof Form ? $record : new Form;
                                                    $probe->slug = $slug;
                                                    $probe->name = (string) ($get('name') ?: $record?->name ?: 'Form');
                                                    $viewUrl = FormPublicUrls::view($probe);

                                                    return new HtmlString(
                                                        '<div class="flex flex-wrap items-center gap-3 text-sm">'
                                                        .'<code class="break-all rounded-lg bg-gray-50 px-3 py-2 font-mono text-xs dark:bg-gray-950">'.e($viewUrl).'</code>'
                                                        .'<a class="font-medium text-primary-600 hover:underline dark:text-primary-400" href="'.e($viewUrl).'" target="_blank" rel="noopener noreferrer">'
                                                        .e(FormsLang::get('fields.open_form', 'Open form →'))
                                                        .'</a>'
                                                        .'</div>'
                                                    );
                                                })
                                                ->columnSpanFull(),
                                        ]),
                                    ]),
                                Section::make(FormsLang::get('sections.access', 'Who can fill & manage'))
                                    ->description(FormsLang::get(
                                        'sections.access_help',
                                        'Create forms requires the Filament Shield permission Create:Form. Fill audience applies to public /view and /embed. View submissions can further restrict by Spatie roles (empty = any user with View:FormSubmission).',
                                    ))
                                    ->schema([
                                        Select::make('schema.settings.access.fill')
                                            ->label(FormsLang::get('fields.access_fill', 'Who can fill (public runtime)'))
                                            ->options(FormAccessControl::fillOptions())
                                            ->default(FormAccessControl::FILL_PUBLIC)
                                            ->native(false)
                                            ->live(),
                                        TagsInput::make('schema.settings.access.fill_roles')
                                            ->label(FormsLang::get('fields.access_fill_roles', 'Fill roles'))
                                            ->helperText(FormsLang::get('fields.access_fill_roles_help', 'Spatie role names. Only used when fill mode is “Specific roles”.'))
                                            ->visible(fn (Get $get): bool => $get('schema.settings.access.fill') === FormAccessControl::FILL_ROLES)
                                            ->dehydrateStateUsing(fn (mixed $state): array => FormAccessControl::sanitizeRoleList(is_array($state) ? $state : [])),
                                        TagsInput::make('schema.settings.access.view_submissions_roles')
                                            ->label(FormsLang::get('fields.access_view_submissions_roles', 'View submissions — extra roles'))
                                            ->helperText(FormsLang::get(
                                                'fields.access_view_submissions_roles_help',
                                                'Optional. Empty = any staff with View:FormSubmission. Otherwise the user must also have one of these roles.',
                                            ))
                                            ->dehydrateStateUsing(fn (mixed $state): array => FormAccessControl::sanitizeRoleList(is_array($state) ? $state : [])),
                                        Select::make('schema.settings.access.on_delete')
                                            ->label(FormsLang::get('fields.access_on_delete', 'When deleting this form'))
                                            ->options(FormAccessControl::onDeleteOptions())
                                            ->default(FormAccessControl::ON_DELETE_BLOCK)
                                            ->native(false)
                                            ->helperText(FormsLang::get(
                                                'fields.access_on_delete_help',
                                                'Default blocks delete while submissions exist. Soft-delete keeps rows; cascade hard-deletes submissions.',
                                            )),
                                    ]),
                            ]),
                        Tab::make(FormsLang::get('tabs.embed', 'Embed'))
                            ->icon('heroicon-o-code-bracket-square')
                            ->schema([
                                Section::make(FormsLang::get('sections.public_embed', 'Public pages & embed'))
                                    ->description(FormsLang::get(
                                        'sections.public_embed_help',
                                        'Standalone HTML pages on this host. Cross-site iframes require an Embed token (see below): without a matching token + origin the embed will not load. Optional allowed_embed_origins still expands CSP frame-ancestors.',
                                    ))
                                    ->schema([
                                        TagsInput::make('schema.settings.allowed_embed_origins')
                                            ->label(FormsLang::get('fields.allowed_embed_origins', 'Allowed embed origins'))
                                            ->placeholder('https://partner.example')
                                            ->helperText(FormsLang::get(
                                                'fields.allowed_embed_origins_help',
                                                'Extra CSP origins (optional). Prefer creating an Embed token per partner domain for tracking and access control.',
                                            ))
                                            ->suggestions([])
                                            ->dehydrateStateUsing(fn (mixed $state): array => EmbedOriginAllowlist::normalizeList(is_array($state) ? $state : [])),
                                        Placeholder::make('public_embed_snippet')
                                            ->label(FormsLang::get('fields.embed_snippet', 'Embed snippet'))
                                            ->content(function (Get $get, ?Form $record): HtmlString {
                                                $slug = trim((string) ($get('slug') ?: $record?->slug ?: ''));
                                                if ($slug === '') {
                                                    return new HtmlString(
                                                        '<p class="text-sm text-gray-500">'
                                                        .e(FormsLang::get('fields.embed_snippet_need_slug', 'Save a slug to see public URLs and the iframe snippet.'))
                                                        .'</p>'
                                                    );
                                                }

                                                $probe = $record instanceof Form ? $record : new Form;
                                                $probe->slug = $slug;
                                                $probe->name = (string) ($get('name') ?: $record?->name ?: 'Form');

                                                $viewUrl = FormPublicUrls::view($probe);
                                                $embedUrl = FormPublicUrls::embed($probe);
                                                $token = $record instanceof Form
                                                    ? $record->embedTokens()->where('enabled', true)->orderBy('name')->first()
                                                    : null;
                                                if ($token instanceof \Voodflow\Vforms\Models\FormEmbedToken) {
                                                    $embedUrl = FormPublicUrls::embed($probe, $token);
                                                    $iframe = FormPublicUrls::iframeSnippet($probe, $token);
                                                } else {
                                                    $iframe = FormPublicUrls::iframeSnippet($probe);
                                                }

                                                return new HtmlString(
                                                    '<div class="space-y-2 text-sm">'
                                                    .'<p><span class="font-medium">'
                                                    .e(FormsLang::get('fields.public_view_url', 'Standalone page'))
                                                    .':</span> <code class="break-all">'.e($viewUrl).'</code></p>'
                                                    .'<p><span class="font-medium">'
                                                    .e(FormsLang::get('fields.public_embed_url', 'Embed URL'))
                                                    .':</span> <code class="break-all">'.e($embedUrl).'</code></p>'
                                                    .'<p class="font-medium">'
                                                    .e(FormsLang::get('fields.iframe_snippet_label', 'Partner iframe'))
                                                    .'</p>'
                                                    .'<pre class="whitespace-pre-wrap break-all rounded-lg bg-gray-50 p-3 text-xs dark:bg-gray-950">'.e($iframe).'</pre>'
                                                    .'<p class="text-gray-500">'
                                                    .e(FormsLang::get(
                                                        'fields.embed_token_required_note',
                                                        'Create an Embed token for each partner origin (relation “Embed tokens”). The iframe URL must include ?embed_token=… — otherwise the form will not load.',
                                                    ))
                                                    .'</p>'
                                                    .'<p class="text-gray-500">'
                                                    .e(FormsLang::get(
                                                        'fields.embed_lang_note',
                                                        'Optional: append ?lang=en (or ?locale=en) to switch chrome / validation locale. Only host-whitelisted locales are accepted; field labels stay as authored in the schema.',
                                                    ))
                                                    .'</p>'
                                                    .'<p class="text-gray-500">'
                                                    .e(FormsLang::get(
                                                        'fields.embed_samesite_note',
                                                        'Cross-site iframes need third-party cookies for CSRF session: host may set SESSION_SAME_SITE=none;Secure. Do not disable CSRF.',
                                                    ))
                                                    .'</p>'
                                                    .'</div>'
                                                );
                                            }),
                                    ]),
                                SchemaLivewire::make(
                                    EmbedTokensRelationManager::class,
                                    fn (?Form $record): array => [
                                        'ownerRecord' => $record,
                                        'pageClass' => EditForm::class,
                                    ],
                                )
                                    ->key(fn (?Form $record): string => 'embed-tokens-'.(string) ($record?->getKey() ?? 'new'))
                                    ->visible(fn (?Form $record): bool => $record instanceof Form)
                                    ->columnSpanFull(),
                                Placeholder::make('embed_tokens_save_first')
                                    ->hiddenLabel()
                                    ->content(new HtmlString(
                                        '<p class="text-sm text-gray-500">'
                                        .e(FormsLang::get(
                                            'embed_tokens.save_form_first',
                                            'Save the form once to manage embed tokens.',
                                        ))
                                        .'</p>'
                                    ))
                                    ->visible(fn (?Form $record): bool => ! ($record instanceof Form)),
                            ]),
                        Tab::make(FormsLang::get('tabs.settings', 'Settings'))
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([
                                Section::make()->schema([
                                    Toggle::make('schema.settings.store_submissions')->default(true)->label('Store submissions'),
                                    Toggle::make('schema.settings.honeypot')->default(true)->label('Honeypot'),
                                    Toggle::make('schema.settings.dispatch_event')
                                        ->default(true)
                                        ->label(fn (): string => VoodflowIntegration::enabled()
                                            ? FormsLang::get('fields.dispatch_event_voodflow', 'Dispatch FormSubmitted (Voodflow / listeners)')
                                            : FormsLang::get('fields.dispatch_event', 'Dispatch FormSubmitted event')),
                                    Select::make('schema.settings.layout_mode')
                                        ->label(FormsLang::get('fields.layout_mode', 'Layout mode'))
                                        ->options(FormComposableArchitecture::layoutModeOptions())
                                        ->default(FormComposableArchitecture::LAYOUT_SCHEMA)
                                        ->native(false)
                                        ->helperText(FormsLang::get('fields.layout_mode_help', 'Composable canvas mode lands next: bind fields as editable page blocks.')),
                                    TextInput::make('schema.settings.submit_label')
                                        ->label(FormsLang::get('fields.submit_label', 'Submit button label'))
                                        ->default('Submit'),
                                    Textarea::make('schema.settings.intro_text')
                                        ->label(FormsLang::get('fields.intro_text', 'Intro text'))
                                        ->helperText(FormsLang::get('fields.intro_text_help', 'Shown above the fields. For rich copy around the form, add Text blocks in the page editor.'))
                                        ->rows(3),
                                    Textarea::make('schema.settings.outro_text')
                                        ->label(FormsLang::get('fields.outro_text', 'Outro text'))
                                        ->rows(2),
                                    TextInput::make('schema.settings.success_message')
                                        ->label(FormsLang::get('fields.success_message', 'Success message')),
                                    Select::make('schema.settings.after_submit')
                                        ->label(FormsLang::get('fields.after_submit', 'After submit'))
                                        ->options(FormComposableArchitecture::afterSubmitOptions())
                                        ->default(FormComposableArchitecture::AFTER_SUBMIT_RESET)
                                        ->native(false)
                                        ->helperText(FormsLang::get(
                                            'fields.after_submit_help',
                                            'Reset clears the form and returns to step 1. Lock keeps the current view and disables Submit, Back, and inputs.',
                                        )),
                                    TextInput::make('schema.settings.blocked_message')->label('Blocked message'),
                                    TextInput::make('schema.settings.error_message')->label('Error message'),
                                    Toggle::make('schema.settings.notifications.enabled')
                                        ->label(FormsLang::get('fields.notifications_enabled', 'Email notifications'))
                                        ->default(false)
                                        ->inline(false),
                                    TextInput::make('schema.settings.notifications.to')
                                        ->label(FormsLang::get('fields.notifications_to', 'Notify emails'))
                                        ->helperText(FormsLang::get('fields.notifications_to_help', 'Comma-separated recipients'))
                                        ->visible(fn (callable $get): bool => (bool) $get('schema.settings.notifications.enabled')),
                                    TextInput::make('schema.settings.notifications.subject')
                                        ->label('Notification subject')
                                        ->visible(fn (callable $get): bool => (bool) $get('schema.settings.notifications.enabled')),
                                ]),

                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->searchable()->copyable(),
                IconColumn::make('enabled')->boolean(),
                IconColumn::make('schema.settings.available_in_editor')
                    ->label(FormsLang::get('fields.available_in_editor_short', 'Editor'))
                    ->boolean()
                    ->getStateUsing(fn (Form $record): bool => $record->availableInEditor()),
                IconColumn::make('schema.settings.fillable_in_admin')
                    ->label(FormsLang::get('fields.fillable_in_admin_short', 'Admin fill'))
                    ->boolean()
                    ->getStateUsing(fn (Form $record): bool => $record->fillableInAdmin()),
                TextColumn::make('submissions_count')->counts('submissions')->label('Submissions'),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('fill')
                    ->label(FormsLang::get('fill.open', 'Fill'))
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (Form $record): string => FillForm::getUrl(['record' => $record]))
                    ->visible(fn (Form $record): bool => $record->fillableInAdmin()),
                DeleteAction::make()
                    ->before(function (Form $record, DeleteAction $action): void {
                        $assert = FormAccessControl::assertCanDeleteForm($record);
                        if (! $assert['ok']) {
                            $action->failureNotificationTitle($assert['message']);
                            $action->cancel();
                        }
                    })
                    ->using(function (Form $record): void {
                        $policy = FormAccessControl::onDeletePolicy($record);
                        if ($policy === FormAccessControl::ON_DELETE_SOFT_KEEP) {
                            $record->delete();

                            return;
                        }
                        if ($policy === FormAccessControl::ON_DELETE_CASCADE) {
                            $record->submissions()->delete();
                            $record->forceDelete();

                            return;
                        }
                        $record->forceDelete();
                    }),
            ])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            EmbedTokensRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListForms::route('/'),
            'create' => CreateForm::route('/create'),
            'edit' => EditForm::route('/{record}/edit'),
            'fill' => FillForm::route('/{record}/fill'),
        ];
    }

    /**
     * Autocomplete tokens for Checks / gates Left & Right (free typing still allowed).
     *
     * @return list<string>
     */
    public static function checkOperandTokenSuggestions(Get $get): array
    {
        $fields = $get('../../../fields');
        if (! is_array($fields)) {
            $fields = [];
        }

        /** @var DataSourceManager $manager */
        $manager = app(DataSourceManager::class);

        return CheckTokenSuggestions::forSchemaFields(
            array_values($fields),
            static fn (string $sourceKey): array => $manager->suggestMetaKeysForSource($sourceKey),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function mutateSchemaBeforeSave(array $data): array
    {
        $data['schema'] = array_replace_recursive(
            FormSchemaDefaults::schema(),
            is_array($data['schema'] ?? null) ? $data['schema'] : [],
        );

        $availability = is_array($data['schema']['settings']['availability'] ?? null)
            ? $data['schema']['settings']['availability']
            : [];
        $data['schema']['settings']['availability'] = array_merge(FormAvailability::defaults(), [
            'one_per_person' => (bool) ($availability['one_per_person'] ?? false),
            'starts_at' => filled($availability['starts_at'] ?? null)
                ? (string) $availability['starts_at']
                : null,
            'ends_at' => filled($availability['ends_at'] ?? null)
                ? (string) $availability['ends_at']
                : null,
            'max_submissions' => is_numeric($availability['max_submissions'] ?? null) && (int) $availability['max_submissions'] > 0
                ? (int) $availability['max_submissions']
                : null,
        ]);

        $fields = $data['schema']['fields'] ?? [];
        if (is_array($fields)) {
            foreach ($fields as $i => $field) {
                if (! is_array($field)) {
                    continue;
                }

                $data['schema']['fields'][$i]['unique'] = (bool) ($field['unique'] ?? false);
                $min = $field['min_length'] ?? null;
                $max = $field['max_length'] ?? null;
                $data['schema']['fields'][$i]['min_length'] = is_numeric($min) && (int) $min > 0 ? (int) $min : null;
                $data['schema']['fields'][$i]['max_length'] = is_numeric($max) && (int) $max > 0 ? (int) $max : null;
            }
        }

        $checks = $data['schema']['checks'] ?? [];
        if (is_array($checks)) {
            foreach ($checks as $i => $check) {
                if (! is_array($check)) {
                    continue;
                }

                $triggerFields = $check['trigger_fields'] ?? [];
                if (is_string($triggerFields)) {
                    $triggerFields = array_values(array_filter(array_map(
                        'trim',
                        explode(',', $triggerFields),
                    ), static fn (string $v): bool => $v !== ''));
                }

                $data['schema']['checks'][$i]['trigger_fields'] = is_array($triggerFields) ? $triggerFields : [];

                $rules = $check['rules'] ?? [];
                if (! is_array($rules)) {
                    continue;
                }

                foreach ($rules as $ruleIndex => $rule) {
                    if (! is_array($rule)) {
                        continue;
                    }

                    if (array_key_exists('operator', $rule)) {
                        $data['schema']['checks'][$i]['rules'][$ruleIndex]['operator'] = Comparison::normalizeOperator(
                            $rule['operator'],
                        );
                    }
                }
            }
        }

        return $data;
    }

    public static function fieldSupportsOptionalValidation(mixed $type): bool
    {
        return in_array((string) $type, [
            'text', 'email', 'textarea', 'password', 'url', 'tel', 'phone',
            'search', 'number', 'verify', 'select', 'radio',
        ], true);
    }
}
