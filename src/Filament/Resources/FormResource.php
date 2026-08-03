<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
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
use Voodflow\Vforms\Filament\Resources\FormResource\Schemas\FormFieldEditorSchema;
use Voodflow\Vforms\Filament\Widgets\FormAnalyticsBySourceWidget;
use Voodflow\Vforms\Filament\Widgets\FormAnalyticsStatsWidget;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\CheckTokenSuggestions;
use Voodflow\Vforms\Support\Comparison;
use Voodflow\Vforms\Support\DataSources\DataSourceManager;
use Voodflow\Vforms\Support\EmbedOriginAllowlist;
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
                                Placeholder::make('studio_details')
                                    ->hiddenLabel()
                                    ->content(fn (?Form $record): HtmlString => FormStudioOverview::renderDetails($record))
                                    ->columnSpanFull(),
                                SchemaLivewire::make(
                                    FormAnalyticsStatsWidget::class,
                                    fn (?Form $record): array => ['record' => $record],
                                )
                                    ->key(fn (?Form $record): string => 'form-analytics-stats-'.(string) ($record?->getKey() ?? 'new'))
                                    ->visible(fn (?Form $record): bool => $record instanceof Form && $record->exists)
                                    ->columnSpanFull(),
                                SchemaLivewire::make(
                                    FormAnalyticsBySourceWidget::class,
                                    fn (?Form $record): array => ['record' => $record],
                                )
                                    ->key(fn (?Form $record): string => 'form-analytics-source-'.(string) ($record?->getKey() ?? 'new'))
                                    ->visible(fn (?Form $record): bool => $record instanceof Form && $record->exists)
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
                                        ->columnSpan(5),
                                    TextInput::make('slug')
                                        ->label(__('vforms::forms.fields.slug'))
                                        ->required()
                                        ->maxLength(120)
                                        ->unique(ignoreRecord: true)
                                        ->columnSpan(4),
                                    Toggle::make('enabled')
                                        ->label(__('vforms::forms.fields.enabled'))
                                        ->helperText(FormsLang::get('fields.enabled_help', 'Accepts submissions'))
                                        ->default(true)
                                        ->inline(false)
                                        ->columnSpan(3),
                                    Textarea::make('description')
                                        ->label(__('vforms::forms.fields.description'))
                                        ->rows(2)
                                        ->columnSpan(VoodflowIntegration::enabled() ? 8 : 12),
                                    TextInput::make('workflow_id')
                                        ->label(__('vforms::forms.fields.workflow_id'))
                                        ->helperText(__('vforms::forms.fields.workflow_id_help'))
                                        ->visible(fn (): bool => VoodflowIntegration::enabled())
                                        ->columnSpan(4),
                                    Toggle::make('schema.settings.available_in_editor')
                                        ->label(fn (): string => VoodbuilderIntegration::enabled()
                                            ? FormsLang::get('fields.available_in_editor', 'Available in page editor / front')
                                            : FormsLang::get('fields.available_on_front', 'Available on public front'))
                                        ->helperText(fn (): string => VoodbuilderIntegration::enabled()
                                            ? FormsLang::get('fields.available_in_editor_help', 'Off = backend only')
                                            : FormsLang::get('fields.available_on_front_help', 'Off = admin only'))
                                        ->default(true)
                                        ->inline(false)
                                        ->columnSpan(6),
                                    Toggle::make('schema.settings.fillable_in_admin')
                                        ->label(FormsLang::get('fields.fillable_in_admin', 'Fillable in admin'))
                                        ->helperText(FormsLang::get('fields.fillable_in_admin_help', 'Staff can fill from Fill forms'))
                                        ->default(false)
                                        ->inline(false)
                                        ->columnSpan(6),
                                ]),
                            ]),
                        Tab::make(FormsLang::get('tabs.steps', 'Steps / tabs'))
                            ->icon('heroicon-o-rectangle-stack')
                            ->schema([
                                Grid::make(12)->schema([
                                    Select::make('schema.settings.navigation')
                                        ->label(FormsLang::get('fields.navigation', 'Navigation'))
                                        ->options(FormComposableArchitecture::navigationOptions())
                                        ->default(FormComposableArchitecture::NAV_NONE)
                                        ->live()
                                        ->native(false)
                                        ->helperText(FormsLang::get('fields.navigation_help', 'Then assign fields on the Fields tab'))
                                        ->columnSpan(6),
                                    Repeater::make('schema.steps')
                                        ->label(FormsLang::get('fields.steps', 'Steps / tabs'))
                                        ->helperText(FormsLang::get('fields.steps_help', 'Assign fields on the Fields tab'))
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
                                                    ->columnSpan(4),
                                                TextInput::make('id')
                                                    ->required()
                                                    ->maxLength(64)
                                                    ->helperText(FormsLang::get('fields.step_id_help', 'Auto from label'))
                                                    ->columnSpan(4),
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
                            ]),
                        Tab::make(__('vforms::forms.tabs.fields'))
                            ->icon('heroicon-o-queue-list')
                            ->schema([
                                Repeater::make('schema.fields')
                                    ->label(__('vforms::forms.fields.fields'))
                                    ->default([])
                                    ->collapsed()
                                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? $state['name'] ?? null)
                                    ->schema(FormFieldEditorSchema::components())
                                    ->addActionLabel(FormsLang::get('actions.add_field', 'Add field'))
                                    ->columnSpanFull(),
                                Repeater::make('schema.actions')
                                    ->label(FormsLang::get('fields.actions', 'Action buttons'))
                                    ->helperText(fn (): string => VoodflowIntegration::enabled()
                                        ? FormsLang::get('fields.actions_help_voodflow', 'Mid-form buttons → checks + FormActionTriggered')
                                        : FormsLang::get('fields.actions_help', 'Mid-form buttons → checks + FormActionTriggered'))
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
                                                    ? FormsLang::get('fields.action_dispatch_help_voodflow', 'Voodflow / host listeners')
                                                    : FormsLang::get('fields.action_dispatch_help', 'Host listeners'))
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
                                    ->helperText(FormsLang::get('fields.checks_help', 'Gate rules with tokens — see suggestions'))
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
                                            TextInput::make('message')->columnSpan(7),
                                            TextInput::make('trigger_fields')
                                                ->helperText(FormsLang::get('fields.trigger_fields_help', 'Comma-separated, for on_change'))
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
                                                ->columnSpan(5),
                                            Repeater::make('rules')
                                                ->schema([
                                                    TextInput::make('left')
                                                        ->label(FormsLang::get('fields.check_left', 'Left'))
                                                        ->required()
                                                        ->placeholder('{{resolved.student_matricola.meta.training_level}}')
                                                        ->helperText(FormsLang::get(
                                                            'fields.check_token_help',
                                                            'Pick a suggestion or type a token / literal',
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
                                                            'Pick a suggestion or type a token / literal',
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
                                        'Availability, capacity, and public URL',
                                    ))
                                    ->schema([
                                        Grid::make(12)->schema([
                                            Toggle::make('enabled')
                                                ->label(FormsLang::get('fields.enabled', 'Active'))
                                                ->helperText(FormsLang::get('fields.enabled_help', 'Accepts submissions'))
                                                ->inline(false)
                                                ->columnSpan(3),
                                            Toggle::make('schema.settings.availability.one_per_person')
                                                ->label(FormsLang::get('fields.one_per_person', 'One per person'))
                                                ->helperText(FormsLang::get('fields.one_per_person_help', 'One submit per signed-in user'))
                                                ->inline(false)
                                                ->default(false)
                                                ->columnSpan(3),
                                            DateTimePicker::make('schema.settings.availability.starts_at')
                                                ->label(FormsLang::get('fields.starts_at', 'Start date'))
                                                ->helperText(FormsLang::get('fields.starts_at_help', 'Optional'))
                                                ->seconds(false)
                                                ->native(false)
                                                ->columnSpan(3),
                                            DateTimePicker::make('schema.settings.availability.ends_at')
                                                ->label(FormsLang::get('fields.ends_at', 'End date'))
                                                ->helperText(FormsLang::get('fields.ends_at_help', 'Optional'))
                                                ->seconds(false)
                                                ->native(false)
                                                ->columnSpan(3),
                                            TextInput::make('schema.settings.availability.max_submissions')
                                                ->label(FormsLang::get('fields.max_submissions', 'Total capacity'))
                                                ->helperText(FormsLang::get('fields.max_submissions_help', 'Blank = unlimited'))
                                                ->numeric()
                                                ->minValue(1)
                                                ->columnSpan(3),
                                            Placeholder::make('share_form_url')
                                                ->label(FormsLang::get('fields.form_url', 'Form URL'))
                                                ->content(function (Get $get, ?Form $record): HtmlString {
                                                    $slug = trim((string) ($get('slug') ?: $record?->slug ?: ''));
                                                    if ($slug === '') {
                                                        return new HtmlString(
                                                            '<p class="text-sm text-gray-500 dark:text-gray-400">'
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
                                                        .'<code class="break-all rounded-lg bg-gray-50 px-3 py-2 font-mono text-xs ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">'.e($viewUrl).'</code>'
                                                        .'<a class="font-medium text-primary-600 hover:underline dark:text-primary-400" href="'.e($viewUrl).'" target="_blank" rel="noopener noreferrer">'
                                                        .e(FormsLang::get('fields.open_form', 'Open form →'))
                                                        .'</a>'
                                                        .'</div>'
                                                    );
                                                })
                                                ->columnSpan(9),
                                        ]),
                                    ]),
                                Section::make(FormsLang::get('sections.access', 'Who can fill & manage'))
                                    ->description(FormsLang::get(
                                        'sections.access_help',
                                        'Fill audience for /view and /embed. Submissions can add Spatie role filters.',
                                    ))
                                    ->schema([
                                        Grid::make(12)->schema([
                                            Select::make('schema.settings.access.fill')
                                                ->label(FormsLang::get('fields.access_fill', 'Who can fill (public runtime)'))
                                                ->options(FormAccessControl::fillOptions())
                                                ->default(FormAccessControl::FILL_PUBLIC)
                                                ->native(false)
                                                ->live()
                                                ->columnSpan(6),
                                            TagsInput::make('schema.settings.access.fill_roles')
                                                ->label(FormsLang::get('fields.access_fill_roles', 'Fill roles'))
                                                ->helperText(FormsLang::get('fields.access_fill_roles_help', 'Spatie roles when mode is Specific roles'))
                                                ->visible(fn (Get $get): bool => $get('schema.settings.access.fill') === FormAccessControl::FILL_ROLES)
                                                ->dehydrateStateUsing(fn (mixed $state): array => FormAccessControl::sanitizeRoleList(is_array($state) ? $state : []))
                                                ->columnSpan(6),
                                            TagsInput::make('schema.settings.access.view_submissions_roles')
                                                ->label(FormsLang::get('fields.access_view_submissions_roles', 'View submissions — extra roles'))
                                                ->helperText(FormsLang::get(
                                                    'fields.access_view_submissions_roles_help',
                                                    'Empty = any staff with View:FormSubmission',
                                                ))
                                                ->dehydrateStateUsing(fn (mixed $state): array => FormAccessControl::sanitizeRoleList(is_array($state) ? $state : []))
                                                ->columnSpan(6),
                                            Select::make('schema.settings.access.on_delete')
                                                ->label(FormsLang::get('fields.access_on_delete', 'When deleting this form'))
                                                ->options(FormAccessControl::onDeleteOptions())
                                                ->default(FormAccessControl::ON_DELETE_BLOCK)
                                                ->native(false)
                                                ->helperText(FormsLang::get(
                                                    'fields.access_on_delete_help',
                                                    'Block / soft-keep / cascade',
                                                ))
                                                ->columnSpan(6),
                                        ]),
                                    ]),
                            ]),
                        Tab::make(FormsLang::get('tabs.embed', 'Embed'))
                            ->icon('heroicon-o-code-bracket-square')
                            ->schema([
                                Section::make(FormsLang::get('sections.public_embed', 'Public pages & embed'))
                                    ->description(FormsLang::get(
                                        'sections.public_embed_help',
                                        'Cross-site iframes need an Embed token + matching origin.',
                                    ))
                                    ->schema([
                                        Grid::make(12)->schema([
                                            TagsInput::make('schema.settings.allowed_embed_origins')
                                                ->label(FormsLang::get('fields.allowed_embed_origins', 'Allowed embed origins'))
                                                ->placeholder('https://partner.example')
                                                ->helperText(FormsLang::get(
                                                    'fields.allowed_embed_origins_help',
                                                    'Optional CSP extras — prefer Embed tokens',
                                                ))
                                                ->suggestions([])
                                                ->dehydrateStateUsing(fn (mixed $state): array => EmbedOriginAllowlist::normalizeList(is_array($state) ? $state : []))
                                                ->columnSpanFull(),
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
                                                        '<div class="grid grid-cols-1 gap-3 text-sm lg:grid-cols-2">'
                                                        .'<div><div class="text-xs text-gray-500 dark:text-gray-400">'
                                                        .e(FormsLang::get('fields.public_view_url', 'Standalone page'))
                                                        .'</div><code class="mt-1 block break-all rounded-lg bg-gray-50 px-3 py-2 font-mono text-xs ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">'.e($viewUrl).'</code></div>'
                                                        .'<div><div class="text-xs text-gray-500 dark:text-gray-400">'
                                                        .e(FormsLang::get('fields.public_embed_url', 'Embed URL'))
                                                        .'</div><code class="mt-1 block break-all rounded-lg bg-gray-50 px-3 py-2 font-mono text-xs ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">'.e($embedUrl).'</code></div>'
                                                        .'<div class="lg:col-span-2"><div class="mb-1 text-xs font-medium text-gray-700 dark:text-gray-200">'
                                                        .e(FormsLang::get('fields.iframe_snippet_label', 'Partner iframe'))
                                                        .'</div>'
                                                        .'<pre class="whitespace-pre-wrap break-all rounded-lg bg-gray-50 p-3 text-xs ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">'.e($iframe).'</pre>'
                                                        .'<p class="mt-2 text-xs text-gray-500 dark:text-gray-400">'
                                                        .e(FormsLang::get(
                                                            'fields.embed_token_required_note',
                                                            'Embed token required in ?embed_token=… — see manual for locales and CSRF.',
                                                        ))
                                                        .'</p></div>'
                                                        .'</div>'
                                                    );
                                                })
                                                ->columnSpanFull(),
                                        ]),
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
                                Fieldset::make(FormsLang::get('sections.settings_behaviour', 'Behaviour'))
                                    ->columns(12)
                                    ->schema([
                                        Toggle::make('schema.settings.store_submissions')
                                            ->default(true)
                                            ->label(FormsLang::get('fields.store_submissions', 'Store submissions'))
                                            ->inline(false)
                                            ->columnSpan(3),
                                        Toggle::make('schema.settings.honeypot')
                                            ->default(true)
                                            ->label(FormsLang::get('fields.honeypot', 'Honeypot'))
                                            ->inline(false)
                                            ->columnSpan(3),
                                        Toggle::make('schema.settings.dispatch_event')
                                            ->default(true)
                                            ->label(fn (): string => VoodflowIntegration::enabled()
                                                ? FormsLang::get('fields.dispatch_event_voodflow', 'Dispatch FormSubmitted (Voodflow / listeners)')
                                                : FormsLang::get('fields.dispatch_event', 'Dispatch FormSubmitted event'))
                                            ->inline(false)
                                            ->columnSpan(3),
                                        Toggle::make('schema.settings.notifications.enabled')
                                            ->label(FormsLang::get('fields.notifications_enabled', 'Email notifications'))
                                            ->default(false)
                                            ->inline(false)
                                            ->live()
                                            ->columnSpan(3),
                                        Select::make('schema.settings.layout_mode')
                                            ->label(FormsLang::get('fields.layout_mode', 'Layout mode'))
                                            ->options(FormComposableArchitecture::layoutModeOptions())
                                            ->default(FormComposableArchitecture::LAYOUT_SCHEMA)
                                            ->native(false)
                                            ->helperText(FormsLang::get('fields.layout_mode_help', 'Composable canvas coming next'))
                                            ->columnSpan(6),
                                        TextInput::make('schema.settings.submit_label')
                                            ->label(FormsLang::get('fields.submit_label', 'Submit button label'))
                                            ->default('Submit')
                                            ->columnSpan(3),
                                        Select::make('schema.settings.after_submit')
                                            ->label(FormsLang::get('fields.after_submit', 'After submit'))
                                            ->options(FormComposableArchitecture::afterSubmitOptions())
                                            ->default(FormComposableArchitecture::AFTER_SUBMIT_RESET)
                                            ->native(false)
                                            ->helperText(FormsLang::get('fields.after_submit_help', 'Reset or lock after submit'))
                                            ->columnSpan(3),
                                    ]),
                                Fieldset::make(FormsLang::get('sections.settings_copy', 'Copy & messages'))
                                    ->columns(12)
                                    ->schema([
                                        Textarea::make('schema.settings.intro_text')
                                            ->label(FormsLang::get('fields.intro_text', 'Intro text'))
                                            ->helperText(FormsLang::get('fields.intro_text_help', 'Above the fields'))
                                            ->rows(3)
                                            ->columnSpan(6),
                                        Textarea::make('schema.settings.outro_text')
                                            ->label(FormsLang::get('fields.outro_text', 'Outro text'))
                                            ->rows(3)
                                            ->columnSpan(6),
                                        TextInput::make('schema.settings.success_message')
                                            ->label(FormsLang::get('fields.success_message', 'Success message'))
                                            ->columnSpan(4),
                                        TextInput::make('schema.settings.blocked_message')
                                            ->label(FormsLang::get('fields.blocked_message', 'Blocked message'))
                                            ->columnSpan(4),
                                        TextInput::make('schema.settings.error_message')
                                            ->label(FormsLang::get('fields.error_message', 'Error message'))
                                            ->columnSpan(4),
                                    ]),
                                Fieldset::make(FormsLang::get('sections.settings_notifications', 'Notifications'))
                                    ->columns(12)
                                    ->visible(fn (callable $get): bool => (bool) $get('schema.settings.notifications.enabled'))
                                    ->schema([
                                        TextInput::make('schema.settings.notifications.to')
                                            ->label(FormsLang::get('fields.notifications_to', 'Notify emails'))
                                            ->helperText(FormsLang::get('fields.notifications_to_help', 'Comma-separated'))
                                            ->columnSpan(6),
                                        TextInput::make('schema.settings.notifications.subject')
                                            ->label(FormsLang::get('fields.notifications_subject', 'Notification subject'))
                                            ->columnSpan(6),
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
        return FormFieldEditorSchema::fieldSupportsOptionalValidation($type);
    }
}
