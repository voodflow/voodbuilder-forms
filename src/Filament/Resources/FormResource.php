<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources;

use Filament\Actions\Action;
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
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Voodflow\Vforms\Enums\CheckTrigger;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\CreateForm;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\EditForm;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\FillForm;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\ListForms;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormDataSource;
use Voodflow\Vforms\Support\CheckTokenSuggestions;
use Voodflow\Vforms\Support\Comparison;
use Voodflow\Vforms\Support\DataSources\DataSourceManager;
use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;
use Voodflow\Vforms\Support\FormComposableArchitecture;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\FormsLang;
use Voodflow\Vforms\Support\FormsNavigation;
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
                                            Toggle::make('required')->inline(false)->columnSpan(2),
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
                                            Textarea::make('row_pass')
                                                ->label(FormsLang::get('fields.row_pass', 'Row when pass'))
                                                ->rows(2)
                                                ->helperText(FormsLang::get('fields.row_pass_help', 'Tokens: {{item.label}}, {{item.meta.*}}, {{left}}, {{right}}'))
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                                                ->columnSpanFull(),
                                            Textarea::make('row_fail')
                                                ->label(FormsLang::get('fields.row_fail', 'Row when fail'))
                                                ->rows(2)
                                                ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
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
                                                ->helperText(FormsLang::get('fields.visibility_rules_help', 'Optional JSON array: [{"field":"x","operator":"eq","value":"1"}]'))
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
                                    TextInput::make('schema.settings.success_message')->label('Success message'),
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
                DeleteAction::make(),
            ])
            ->defaultSort('name');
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
}
