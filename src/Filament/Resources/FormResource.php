<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire as SchemaLivewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Voodflow\Vforms\Enums\CheckTrigger;
use Voodflow\Vforms\Filament\Actions\CreateFormTranslationAction;
use Voodflow\Vforms\Filament\Actions\DeleteFormTranslationsAction;
use Voodflow\Vforms\Filament\Columns\TranslationLocaleColumn;
use Voodflow\Vforms\Filament\Concerns\ConfiguresTranslatableLocaleField;
use Voodflow\Vforms\Filament\Concerns\ListsCanonicalTranslationGroups;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\CreateForm;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\EditForm;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\FillForm;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\ListForms;
use Voodflow\Vforms\Filament\Resources\FormResource\RelationManagers\EmbedTokensRelationManager;
use Voodflow\Vforms\Filament\Resources\FormResource\Schemas\FormChecksEditorSchema;
use Voodflow\Vforms\Filament\Resources\FormResource\Schemas\FormFieldEditorSchema;
use Voodflow\Vforms\Filament\Widgets\FormAnalyticsBySourceWidget;
use Voodflow\Vforms\Filament\Widgets\FormAnalyticsStatsWidget;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormEmbedToken;
use Voodflow\Vforms\Support\Captcha\CaptchaVerifier;
use Voodflow\Vforms\Support\CheckTokenSuggestions;
use Voodflow\Vforms\Support\Comparison;
use Voodflow\Vforms\Support\DataSources\DataSourceManager;
use Voodflow\Vforms\Support\EmbedOriginAllowlist;
use Voodflow\Vforms\Support\FormAccessControl;
use Voodflow\Vforms\Support\FormAvailability;
use Voodflow\Vforms\Support\FormBuilderComposition;
use Voodflow\Vforms\Support\FormBuilderPreview;
use Voodflow\Vforms\Support\FormComposableArchitecture;
use Voodflow\Vforms\Support\FormGatePresets;
use Voodflow\Vforms\Support\FormIcons;
use Voodflow\Vforms\Support\FormPublicLocale;
use Voodflow\Vforms\Support\FormPublicUrls;
use Voodflow\Vforms\Support\FormRuleAst;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\FormsLang;
use Voodflow\Vforms\Support\FormsNavigation;
use Voodflow\Vforms\Support\FormStudioOverview;
use Voodflow\Vforms\Support\FormTranslation;
use Voodflow\Vforms\Support\Templates\FormTemplateCatalog;
use Voodflow\Vforms\Support\VoodbuilderIntegration;
use Voodflow\Vforms\Support\VoodflowIntegration;

class FormResource extends Resource
{
    use ConfiguresTranslatableLocaleField;
    use ListsCanonicalTranslationGroups;

    protected static ?string $model = Form::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';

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
                Section::make(FormsLang::get('templates.choose', 'Choose a template'))
                    ->description(FormsLang::get(
                        'templates.choose_help',
                        'Start blank or pick a DummyJSON sample — icon, category, and field count help you scan options quickly.',
                    ))
                    ->icon(Heroicon::OutlinedSparkles)
                    ->visibleOn('create')
                    ->collapsed(false)
                    ->schema([
                        Grid::make(12)->schema([
                            TextInput::make('_template_search')
                                ->label(FormsLang::get('templates.search', 'Search templates'))
                                ->placeholder(FormsLang::get('templates.search_placeholder', 'Name, category, description…'))
                                ->dehydrated(false)
                                ->live(debounce: 300)
                                ->columnSpan(6),
                            ToggleButtons::make('_template_category')
                                ->label(FormsLang::get('templates.category', 'Category'))
                                ->options(function (): array {
                                    $opts = ['' => FormsLang::get('templates.category_all', 'All')];
                                    foreach (FormTemplateCatalog::categories() as $cat) {
                                        $opts[$cat] = $cat;
                                    }

                                    return $opts;
                                })
                                ->default('')
                                ->inline()
                                ->dehydrated(false)
                                ->live()
                                ->columnSpan(6),
                            Select::make('_template_id')
                                ->label(FormsLang::get('templates.template', 'Template'))
                                ->options(fn (Get $get): array => FormTemplateCatalog::selectOptionsHtml(
                                    'dummyjson',
                                    filled($get('_template_category')) ? (string) $get('_template_category') : null,
                                    filled($get('_template_search')) ? (string) $get('_template_search') : null,
                                ))
                                ->allowHtml()
                                ->searchable()
                                ->native(false)
                                ->dehydrated(false)
                                ->live()
                                ->afterStateUpdated(function (?string $state, Set $set): void {
                                    self::applyTemplateToFormState($state, $set);
                                })
                                ->helperText(FormsLang::get(
                                    'templates.template_help',
                                    'Selecting a template fills name, slug, description, icon, and builder fields. You can still edit everything after.',
                                ))
                                ->columnSpanFull(),
                        ]),
                    ])
                    ->columnSpanFull(),
                Tabs::make('form_builder')
                    ->persistTabInQueryString('form-tab')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('vforms::forms.tabs.general'))
                            ->icon('heroicon-o-adjustments-horizontal')
                            ->schema([
                                Grid::make(12)->schema([
                                    Section::make(FormsLang::get('sections.identity', 'Identity'))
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
                                                    ->columnSpan(['default' => 12, 'lg' => 8]),
                                                TextInput::make('slug')
                                                    ->label(__('vforms::forms.fields.slug'))
                                                    ->required()
                                                    ->maxLength(120)
                                                    ->unique(
                                                        ignoreRecord: true,
                                                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where(
                                                            'locale',
                                                            $get('locale') ?? FormPublicLocale::default(),
                                                        ),
                                                    )
                                                    ->columnSpan(['default' => 12, 'lg' => 4]),
                                                Textarea::make('description')
                                                    ->label(__('vforms::forms.fields.description'))
                                                    ->rows(2)
                                                    ->columnSpanFull(),
                                            ]),
                                        ])
                                        ->columnSpan(['default' => 12, 'lg' => 8]),
                                    Section::make(FormsLang::get('sections.status', 'Status'))
                                        ->schema([
                                            Grid::make(12)->schema([
                                                Toggle::make('enabled')
                                                    ->label(__('vforms::forms.fields.enabled'))
                                                    ->helperText(FormsLang::get('fields.enabled_help', 'Accepts submissions'))
                                                    ->default(true)
                                                    ->inline(false)
                                                    ->columnSpan(['default' => 12, 'md' => 4]),
                                                Toggle::make('schema.settings.available_in_editor')
                                                    ->label(fn (): string => VoodbuilderIntegration::enabled()
                                                        ? FormsLang::get('fields.available_in_editor', 'Available in page editor / front')
                                                        : FormsLang::get('fields.available_on_front', 'Available on public front'))
                                                    ->helperText(fn (): string => VoodbuilderIntegration::enabled()
                                                        ? FormsLang::get('fields.available_in_editor_help', 'Off = backend only')
                                                        : FormsLang::get('fields.available_on_front_help', 'Off = admin only'))
                                                    ->default(true)
                                                    ->inline(false)
                                                    ->columnSpan(['default' => 12, 'md' => 4]),
                                                Toggle::make('schema.settings.fillable_in_admin')
                                                    ->label(FormsLang::get('fields.fillable_in_admin', 'Fillable in admin'))
                                                    ->helperText(FormsLang::get('fields.fillable_in_admin_help', 'Staff can fill from Fill forms'))
                                                    ->default(false)
                                                    ->inline(false)
                                                    ->columnSpan(['default' => 12, 'md' => 4]),
                                            ]),
                                        ])
                                        ->columnSpan(['default' => 12, 'lg' => 4]),
                                    Section::make(FormsLang::get('sections.locale', 'Locale'))
                                        ->visible(fn (): bool => FormTranslation::localizationEnabled())
                                        ->schema([
                                            Grid::make(12)->schema([
                                                static::translatableLocaleSelect(
                                                    Select::make('locale')
                                                        ->label(FormsLang::get('fields.language', 'Language'))
                                                        ->options(fn (): array => FormPublicLocale::options())
                                                        ->default(fn (): string => FormPublicLocale::default())
                                                        ->required()
                                                        ->native(false),
                                                    Form::class,
                                                    static::class,
                                                )->columnSpan(['default' => 12, 'lg' => 4]),
                                                Placeholder::make('translation_links')
                                                    ->label(FormsLang::get('fields.translations', 'Translations'))
                                                    ->content(function (?Form $record): HtmlString | string {
                                                        if ($record === null || blank($record->translation_group_id)) {
                                                            return FormsLang::get('translation.none_yet', 'No linked translations yet.');
                                                        }

                                                        $siblings = Form::query()
                                                            ->where('translation_group_id', $record->translation_group_id)
                                                            ->whereKeyNot($record->getKey())
                                                            ->orderBy('locale')
                                                            ->get();

                                                        if ($siblings->isEmpty()) {
                                                            return FormsLang::get('translation.none_yet', 'No linked translations yet.');
                                                        }

                                                        $links = $siblings
                                                            ->map(function (Form $form): string {
                                                                $label = FormPublicLocale::options()[$form->locale] ?? $form->locale;
                                                                $url = static::getUrl('edit', ['record' => $form]);

                                                                return '<a href="' . e($url) . '" class="inline-flex items-center rounded-md bg-primary-50 px-2 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/10 hover:bg-primary-100 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30 dark:hover:bg-primary-400/20">' . e($label) . '</a>';
                                                            })
                                                            ->implode(' ');

                                                        return new HtmlString(
                                                            '<div class="flex flex-wrap items-center gap-1.5">' . $links . '</div>'
                                                        );
                                                    })
                                                    ->visibleOn('edit')
                                                    ->columnSpan(['default' => 12, 'lg' => 8]),
                                            ]),
                                        ])
                                        ->columnSpan(['default' => 12, 'lg' => 6]),
                                    Section::make(FormsLang::get('sections.presentation', 'Presentation'))
                                        ->schema([
                                            Grid::make(12)->schema([
                                                Select::make('schema.settings.icon')
                                                    ->label(FormsLang::get('fields.icon', 'Icon'))
                                                    ->options(fn (): array => FormIcons::formIconSelectOptions())
                                                    ->allowHtml()
                                                    ->searchable()
                                                    ->native(false)
                                                    ->default(FormIcons::DEFAULT_FORM)
                                                    ->helperText(FormsLang::get('fields.icon_help', 'Shown in the forms list and template cards'))
                                                    ->columnSpan(['default' => 12, 'lg' => VoodflowIntegration::enabled() ? 8 : 12]),
                                                TextInput::make('workflow_id')
                                                    ->label(__('vforms::forms.fields.workflow_id'))
                                                    ->helperText(__('vforms::forms.fields.workflow_id_help'))
                                                    ->visible(fn (): bool => VoodflowIntegration::enabled())
                                                    ->columnSpan(['default' => 12, 'lg' => 4]),
                                            ]),
                                        ])
                                        ->columnSpan(fn (): array => FormTranslation::localizationEnabled()
                                            ? ['default' => 12, 'lg' => 6]
                                            : ['default' => 12, 'lg' => 12]),
                                ]),
                            ]),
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
                                    ->key(fn (?Form $record): string => 'form-analytics-stats-' . (string) ($record?->getKey() ?? 'new'))
                                    ->visible(fn (?Form $record): bool => $record instanceof Form && $record->exists)
                                    ->columnSpanFull(),
                                SchemaLivewire::make(
                                    FormAnalyticsBySourceWidget::class,
                                    fn (?Form $record): array => ['record' => $record],
                                )
                                    ->key(fn (?Form $record): string => 'form-analytics-source-' . (string) ($record?->getKey() ?? 'new'))
                                    ->visible(fn (?Form $record): bool => $record instanceof Form && $record->exists)
                                    ->columnSpanFull(),
                            ]),
                        Tab::make(FormsLang::get('tabs.builder', 'Builder'))
                            ->icon('heroicon-o-wrench-screwdriver')
                            ->schema([
                                Grid::make(12)->schema([
                                    Grid::make(1)
                                        ->schema([
                                            Select::make('schema.settings.navigation')
                                                ->label(FormsLang::get('fields.navigation', 'Navigation'))
                                                ->options(FormComposableArchitecture::navigationOptions())
                                                ->default(FormComposableArchitecture::NAV_NONE)
                                                ->live()
                                                ->native(false)
                                                ->helperText(FormsLang::get(
                                                    'fields.navigation_help',
                                                    'Single page, wizard steps, or tabs — structure below updates accordingly',
                                                ))
                                                ->afterStateUpdated(function (?string $state, Set $set, Get $get, Select $component): void {
                                                    $schema = is_array($get('schema')) ? $get('schema') : [];
                                                    $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];
                                                    $settings['navigation'] = (string) ($state ?? FormComposableArchitecture::NAV_NONE);
                                                    $schema['settings'] = $settings;
                                                    $flat = FormBuilderComposition::flattenFromAdmin($schema);
                                                    $nested = FormBuilderComposition::nestForAdmin($flat);
                                                    $set('schema.builder_sections', $nested['builder_sections'] ?? []);
                                                    $set('schema.builder_fields', $nested['builder_fields'] ?? []);
                                                    self::refreshBuilderPreview($component);
                                                })
                                                ->columnSpanFull(),
                                            Select::make('schema.settings.steps_style')
                                                ->label(FormsLang::get('fields.steps_style', 'Steps style'))
                                                ->options(FormComposableArchitecture::stepsStyleOptions())
                                                ->default(FormComposableArchitecture::STEPS_STYLE_PROGRESS)
                                                ->live()
                                                ->native(false)
                                                ->helperText(FormsLang::get(
                                                    'fields.steps_style_help',
                                                    'Progress = filled discs + checkmarks; Circles = hollow rings; Simple = compact row. Fine-tune with Custom CSS in Settings.',
                                                ))
                                                ->visible(fn (Get $get): bool => (string) $get('schema.settings.navigation') === FormComposableArchitecture::NAV_STEPS)
                                                ->afterStateUpdated(self::refreshBuilderPreview(...))
                                                ->columnSpanFull(),
                                            Repeater::make('schema.builder_sections')
                                                ->label(FormsLang::get('builder.sections', 'Sections'))
                                                ->helperText(FormsLang::get(
                                                    'builder.sections_help',
                                                    'Each section becomes a step or tab. Drag to reorder.',
                                                ))
                                                ->default([])
                                                ->live(onBlur: true)
                                                ->partiallyRenderAfterActionsCalled()
                                                ->afterStateUpdated(self::refreshBuilderPreview(...))
                                                ->reorderable()
                                                ->collapsible()
                                                ->collapsed()
                                                ->dehydrated(fn (Get $get): bool => in_array(
                                                    (string) $get('schema.settings.navigation'),
                                                    [FormComposableArchitecture::NAV_STEPS, FormComposableArchitecture::NAV_TABS],
                                                    true,
                                                ))
                                                ->itemLabel(fn (array $state): ?string => $state['label'] ?? $state['id'] ?? null)
                                                ->schema([
                                                    Grid::make(12)->schema([
                                                        TextInput::make('label')
                                                            ->label(FormsLang::get('builder.section_label', 'Section label'))
                                                            ->required()
                                                            ->maxLength(120)
                                                            ->helperText(FormsLang::get(
                                                                'builder.section_label_help',
                                                                'Name only (e.g. Studente). The stepper shows 1/2/3 automatically.',
                                                            ))
                                                            ->live(onBlur: true)
                                                            ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                                                                if (blank($get('id'))) {
                                                                    $set('id', Str::slug((string) $state));
                                                                }
                                                            })
                                                            ->columnSpan(5),
                                                        TextInput::make('id')
                                                            ->label(FormsLang::get('builder.section_id', 'Section id'))
                                                            ->required()
                                                            ->maxLength(64)
                                                            ->helperText(FormsLang::get('fields.step_id_help', 'Auto from label'))
                                                            ->columnSpan(3),
                                                        TextInput::make('description')
                                                            ->label(FormsLang::get('builder.section_description', 'Description'))
                                                            ->columnSpan(4),
                                                        Repeater::make('fields')
                                                            ->label(FormsLang::get('builder.section_fields', 'Fields'))
                                                            ->default([])
                                                            ->collapsed()
                                                            ->collapsible()
                                                            ->reorderable()
                                                            ->live(onBlur: true)
                                                            ->partiallyRenderAfterActionsCalled()
                                                            ->afterStateUpdated(self::refreshBuilderPreview(...))
                                                            ->itemLabel(fn (array $state): ?HtmlString => FormIcons::fieldCollapsedItemLabel($state))
                                                            ->schema(FormFieldEditorSchema::components(nestedInSection: true))
                                                            ->addActionLabel(FormsLang::get('actions.add_field', 'Add field'))
                                                            ->columnSpanFull(),
                                                    ]),
                                                ])
                                                ->addActionLabel(FormsLang::get('actions.add_section', 'Add section'))
                                                ->visible(fn (Get $get): bool => in_array(
                                                    (string) $get('schema.settings.navigation'),
                                                    [FormComposableArchitecture::NAV_STEPS, FormComposableArchitecture::NAV_TABS],
                                                    true,
                                                ))
                                                ->columnSpanFull(),
                                            Repeater::make('schema.builder_fields')
                                                ->label(FormsLang::get('builder.fields', 'Fields'))
                                                ->helperText(FormsLang::get(
                                                    'builder.fields_help',
                                                    'Add and reorder fields. Expand a row to edit General / Validation / Visibility.',
                                                ))
                                                ->default([])
                                                ->live(onBlur: true)
                                                ->partiallyRenderAfterActionsCalled()
                                                ->afterStateUpdated(self::refreshBuilderPreview(...))
                                                ->collapsed()
                                                ->collapsible()
                                                ->reorderable()
                                                ->dehydrated(fn (Get $get): bool => (string) $get('schema.settings.navigation') === FormComposableArchitecture::NAV_NONE
                                                    || blank($get('schema.settings.navigation')))
                                                ->itemLabel(fn (array $state): ?HtmlString => FormIcons::fieldCollapsedItemLabel($state))
                                                ->schema(FormFieldEditorSchema::components())
                                                ->addActionLabel(FormsLang::get('actions.add_field', 'Add field'))
                                                ->visible(fn (Get $get): bool => (string) $get('schema.settings.navigation') === FormComposableArchitecture::NAV_NONE
                                                    || blank($get('schema.settings.navigation')))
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
                                        ])
                                        ->columnSpan(['default' => 12, 'lg' => 6]),
                                    Placeholder::make('builder_preview')
                                        ->key('vformsBuilderPreview')
                                        ->hiddenLabel()
                                        ->content(function (Get $get, ?Form $record, $livewire): HtmlString {
                                            if (is_object($livewire) && method_exists($livewire, 'vformsBuilderPreviewContent')) {
                                                return $livewire->vformsBuilderPreviewContent($get, $record);
                                            }

                                            return FormBuilderPreview::html($get, $record);
                                        })
                                        ->columnSpan(['default' => 12, 'lg' => 6]),
                                ]),
                            ]),
                        Tab::make(FormsLang::get('tabs.checks', 'Form rules'))
                            ->icon('heroicon-o-shield-check')
                            ->schema(FormChecksEditorSchema::components()),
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
                                                            . e(FormsLang::get('fields.form_url_need_slug', 'Save a slug to see the public form URL.'))
                                                            . '</p>'
                                                        );
                                                    }

                                                    $probe = $record instanceof Form ? $record : new Form;
                                                    $probe->slug = $slug;
                                                    $probe->name = (string) ($get('name') ?: $record?->name ?: 'Form');
                                                    $viewUrl = FormPublicUrls::view($probe);

                                                    return new HtmlString(
                                                        '<div class="flex flex-wrap items-center gap-3 text-sm">'
                                                        . '<code class="break-all rounded-lg bg-gray-50 px-3 py-2 font-mono text-xs ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">' . e($viewUrl) . '</code>'
                                                        . '<a class="font-medium text-primary-600 hover:underline dark:text-primary-400" href="' . e($viewUrl) . '" target="_blank" rel="noopener noreferrer">'
                                                        . e(FormsLang::get('fields.open_form', 'Open form →'))
                                                        . '</a>'
                                                        . '</div>'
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
                                        Grid::make(12)
                                            ->key('vformsAccessFill')
                                            ->schema([
                                                Select::make('schema.settings.access.fill')
                                                    ->label(FormsLang::get('fields.access_fill', 'Who can fill (public runtime)'))
                                                    ->options(FormAccessControl::fillOptions())
                                                    ->default(FormAccessControl::FILL_PUBLIC)
                                                    ->native(false)
                                                    ->live()
                                                    ->afterStateUpdated(function (Select $component): void {
                                                        $component->getContainer()->getParentComponent()?->partiallyRender();
                                                    })
                                                    ->columnSpan(6),
                                                Select::make('schema.settings.access.fill_roles')
                                                    ->label(FormsLang::get('fields.access_fill_roles', 'Fill roles'))
                                                    ->helperText(FormsLang::get(
                                                        'fields.access_fill_roles_help',
                                                        'Pick Spatie roles (or type a known role name). Used when mode is Specific roles.',
                                                    ))
                                                    ->multiple()
                                                    ->searchable()
                                                    ->native(false)
                                                    ->options(fn (): array => FormAccessControl::roleSelectOptions())
                                                    ->visible(fn (Get $get): bool => $get('schema.settings.access.fill') === FormAccessControl::FILL_ROLES)
                                                    ->dehydratedWhenHidden()
                                                    ->dehydrateStateUsing(fn (mixed $state): array => FormAccessControl::sanitizeRoleList(is_array($state) ? $state : []))
                                                    ->columnSpan(6),
                                                Select::make('schema.settings.access.view_submissions_roles')
                                                    ->label(FormsLang::get('fields.access_view_submissions_roles', 'View submissions — extra roles'))
                                                    ->helperText(FormsLang::get(
                                                        'fields.access_view_submissions_roles_help',
                                                        'Empty = any staff with View:FormSubmission. Pick from Spatie roles.',
                                                    ))
                                                    ->multiple()
                                                    ->searchable()
                                                    ->native(false)
                                                    ->options(fn (): array => FormAccessControl::roleSelectOptions())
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
                                        'The iframe snippet is what partners paste on their site. Embed tokens + origins enforce who may load that iframe (CSP frame-ancestors / token check). Allowed embed origins below are optional CSP extras — prefer creating an Embed token with a matching origin.',
                                    ))
                                    ->schema([
                                        Grid::make(12)->schema([
                                            TagsInput::make('schema.settings.allowed_embed_origins')
                                                ->label(FormsLang::get('fields.allowed_embed_origins', 'Allowed embed origins'))
                                                ->placeholder('https://partner.example')
                                                ->helperText(FormsLang::get(
                                                    'fields.allowed_embed_origins_help',
                                                    'Optional extra CSP frame-ancestors hosts. This is not the iframe HTML — use the snippet below. Prefer Embed tokens (relation) with a fixed origin for partner embeds.',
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
                                                            . e(FormsLang::get('fields.embed_snippet_need_slug', 'Save a slug to see public URLs and the iframe snippet.'))
                                                            . '</p>'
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
                                                    if ($token instanceof FormEmbedToken) {
                                                        $embedUrl = FormPublicUrls::embed($probe, $token);
                                                        $iframe = FormPublicUrls::iframeSnippet($probe, $token);
                                                    } else {
                                                        $iframe = FormPublicUrls::iframeSnippet($probe);
                                                    }

                                                    return new HtmlString(
                                                        '<div class="grid grid-cols-1 gap-3 text-sm lg:grid-cols-2">'
                                                        . '<div><div class="text-xs text-gray-500 dark:text-gray-400">'
                                                        . e(FormsLang::get('fields.public_view_url', 'Standalone page'))
                                                        . '</div><code class="mt-1 block break-all rounded-lg bg-gray-50 px-3 py-2 font-mono text-xs ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">' . e($viewUrl) . '</code></div>'
                                                        . '<div><div class="text-xs text-gray-500 dark:text-gray-400">'
                                                        . e(FormsLang::get('fields.public_embed_url', 'Embed URL'))
                                                        . '</div><code class="mt-1 block break-all rounded-lg bg-gray-50 px-3 py-2 font-mono text-xs ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">' . e($embedUrl) . '</code></div>'
                                                        . '<div class="lg:col-span-2"><div class="mb-1 text-xs font-medium text-gray-700 dark:text-gray-200">'
                                                        . e(FormsLang::get('fields.iframe_snippet_label', 'Partner iframe'))
                                                        . '</div>'
                                                        . '<pre class="whitespace-pre-wrap break-all rounded-lg bg-gray-50 p-3 text-xs ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">' . e($iframe) . '</pre>'
                                                        . '<p class="mt-2 text-xs text-gray-500 dark:text-gray-400">'
                                                        . e(FormsLang::get(
                                                            'fields.embed_token_required_note',
                                                            'Embed token required in ?embed_token=… — see manual for locales and CSRF.',
                                                        ))
                                                        . '</p></div>'
                                                        . '</div>'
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
                                    ->key(fn (?Form $record): string => 'embed-tokens-' . (string) ($record?->getKey() ?? 'new'))
                                    ->visible(fn (?Form $record): bool => $record instanceof Form)
                                    ->columnSpanFull(),
                                Placeholder::make('embed_tokens_save_first')
                                    ->hiddenLabel()
                                    ->content(new HtmlString(
                                        '<p class="text-sm text-gray-500">'
                                        . e(FormsLang::get(
                                            'embed_tokens.save_form_first',
                                            'Save the form once to manage embed tokens.',
                                        ))
                                        . '</p>'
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
                                            ->helperText(FormsLang::get(
                                                'fields.notifications_enabled_help',
                                                'Send an email when a submission succeeds. Recipients are required below.',
                                            ))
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
                                            ->live()
                                            ->helperText(FormsLang::get(
                                                'fields.after_submit_help',
                                                'Reset: show success panel with “Submit another”. Lock: success panel only. Redirect: go to URL or thank-you path.',
                                            ))
                                            ->columnSpan(3),
                                        TextInput::make('schema.settings.redirect_url')
                                            ->label(FormsLang::get('fields.redirect_url', 'Redirect URL'))
                                            ->helperText(FormsLang::get(
                                                'fields.redirect_url_help',
                                                'Absolute https URL or same-origin path (/thanks). Used when After submit = Redirect.',
                                            ))
                                            ->placeholder('https://example.com/thanks')
                                            ->visible(fn (Get $get): bool => (string) $get('schema.settings.after_submit') === FormComposableArchitecture::AFTER_SUBMIT_REDIRECT)
                                            ->columnSpan(6),
                                        TextInput::make('schema.settings.thank_you_page')
                                            ->label(FormsLang::get('fields.thank_you_page', 'Thank-you path'))
                                            ->helperText(FormsLang::get(
                                                'fields.thank_you_page_help',
                                                'Fallback path when Redirect URL is empty (e.g. /thank-you).',
                                            ))
                                            ->placeholder('/thank-you')
                                            ->visible(fn (Get $get): bool => (string) $get('schema.settings.after_submit') === FormComposableArchitecture::AFTER_SUBMIT_REDIRECT)
                                            ->columnSpan(6),
                                        Textarea::make('schema.settings.custom_css')
                                            ->label(FormsLang::get('fields.custom_css', 'Custom CSS'))
                                            ->helperText(FormsLang::get(
                                                'fields.custom_css_help',
                                                'Optional. Injected after form chrome. Hooks: .vforms-form, .vforms-form-steps--progress|circles|simple, .vforms-form-step__index',
                                            ))
                                            ->rows(6)
                                            ->columnSpanFull(),
                                    ]),
                                Fieldset::make(FormsLang::get('sections.settings_spam', 'Spam protection'))
                                    ->columns(12)
                                    ->schema([
                                        Toggle::make('schema.settings.captcha.enabled')
                                            ->label(FormsLang::get('fields.captcha_enabled', 'Captcha'))
                                            ->helperText(FormsLang::get(
                                                'fields.captcha_enabled_help',
                                                'Requires site/secret keys in config (FORMS_TURNSTILE_* / FORMS_RECAPTCHA_*). Works with honeypot.',
                                            ))
                                            ->default(false)
                                            ->live()
                                            ->inline(false)
                                            ->columnSpan(3),
                                        Select::make('schema.settings.captcha.driver')
                                            ->label(FormsLang::get('fields.captcha_driver', 'Captcha driver'))
                                            ->options(CaptchaVerifier::driverOptions())
                                            ->default(CaptchaVerifier::DRIVER_NONE)
                                            ->native(false)
                                            ->visible(fn (Get $get): bool => (bool) $get('schema.settings.captcha.enabled'))
                                            ->columnSpan(4),
                                    ]),
                                Fieldset::make(FormsLang::get('sections.settings_webhook', 'Webhook'))
                                    ->columns(12)
                                    ->schema([
                                        Toggle::make('schema.settings.webhook.enabled')
                                            ->label(FormsLang::get('fields.webhook_enabled', 'Outbound webhook'))
                                            ->helperText(FormsLang::get(
                                                'fields.webhook_enabled_help',
                                                'POST JSON to your URL on successful submit (no Voodflow required).',
                                            ))
                                            ->default(false)
                                            ->live()
                                            ->inline(false)
                                            ->columnSpan(3),
                                        TextInput::make('schema.settings.webhook.url')
                                            ->label(FormsLang::get('fields.webhook_url', 'Webhook URL'))
                                            ->url()
                                            ->visible(fn (Get $get): bool => (bool) $get('schema.settings.webhook.enabled'))
                                            ->required(fn (Get $get): bool => (bool) $get('schema.settings.webhook.enabled'))
                                            ->columnSpan(6),
                                        TextInput::make('schema.settings.webhook.secret')
                                            ->label(FormsLang::get('fields.webhook_secret', 'HMAC secret'))
                                            ->password()
                                            ->revealable()
                                            ->helperText(FormsLang::get(
                                                'fields.webhook_secret_help',
                                                'Optional. Sent as X-Vforms-Signature: sha256=…',
                                            ))
                                            ->visible(fn (Get $get): bool => (bool) $get('schema.settings.webhook.enabled'))
                                            ->columnSpan(3),
                                    ]),
                                Fieldset::make(FormsLang::get('sections.settings_auto_reply', 'Auto-reply'))
                                    ->columns(12)
                                    ->schema([
                                        Toggle::make('schema.settings.auto_reply.enabled')
                                            ->label(FormsLang::get('fields.auto_reply_enabled', 'Auto-reply to submitter'))
                                            ->default(false)
                                            ->live()
                                            ->inline(false)
                                            ->columnSpan(3),
                                        TextInput::make('schema.settings.auto_reply.email_field')
                                            ->label(FormsLang::get('fields.auto_reply_email_field', 'Email field name'))
                                            ->default('email')
                                            ->visible(fn (Get $get): bool => (bool) $get('schema.settings.auto_reply.enabled'))
                                            ->columnSpan(3),
                                        TextInput::make('schema.settings.auto_reply.subject')
                                            ->label(FormsLang::get('fields.auto_reply_subject', 'Subject'))
                                            ->visible(fn (Get $get): bool => (bool) $get('schema.settings.auto_reply.enabled'))
                                            ->columnSpan(6),
                                        Textarea::make('schema.settings.auto_reply.body')
                                            ->label(FormsLang::get('fields.auto_reply_body', 'Body'))
                                            ->rows(3)
                                            ->visible(fn (Get $get): bool => (bool) $get('schema.settings.auto_reply.enabled'))
                                            ->columnSpan(9),
                                        Toggle::make('schema.settings.auto_reply.double_opt_in')
                                            ->label(FormsLang::get('fields.auto_reply_doi', 'Double opt-in note'))
                                            ->helperText(FormsLang::get(
                                                'fields.auto_reply_doi_help',
                                                'Appends a confirmation note to the auto-reply. Dedicated confirm link comes later.',
                                            ))
                                            ->default(false)
                                            ->inline(false)
                                            ->visible(fn (Get $get): bool => (bool) $get('schema.settings.auto_reply.enabled'))
                                            ->columnSpan(3),
                                    ]),
                                Fieldset::make(FormsLang::get('sections.settings_prefill', 'Prefill'))
                                    ->columns(12)
                                    ->schema([
                                        Toggle::make('schema.settings.prefill.enabled')
                                            ->label(FormsLang::get('fields.prefill_enabled', 'Enable prefill'))
                                            ->helperText(FormsLang::get(
                                                'fields.prefill_enabled_help',
                                                'Fill fields from query string, logged-in user, or ?prefill_token=…',
                                            ))
                                            ->default(false)
                                            ->live()
                                            ->inline(false)
                                            ->columnSpan(3),
                                        Toggle::make('schema.settings.prefill.from_query')
                                            ->label(FormsLang::get('fields.prefill_from_query', 'From query string'))
                                            ->default(true)
                                            ->inline(false)
                                            ->visible(fn (Get $get): bool => (bool) $get('schema.settings.prefill.enabled'))
                                            ->columnSpan(3),
                                        Toggle::make('schema.settings.prefill.from_auth')
                                            ->label(FormsLang::get('fields.prefill_from_auth', 'From logged-in user'))
                                            ->default(true)
                                            ->inline(false)
                                            ->visible(fn (Get $get): bool => (bool) $get('schema.settings.prefill.enabled'))
                                            ->columnSpan(3),
                                        Toggle::make('schema.settings.prefill.from_token')
                                            ->label(FormsLang::get('fields.prefill_from_token', 'From signed token'))
                                            ->default(true)
                                            ->inline(false)
                                            ->visible(fn (Get $get): bool => (bool) $get('schema.settings.prefill.enabled'))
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
                                            ->helperText(FormsLang::get(
                                                'fields.success_message_help',
                                                'Shown in the post-submit result panel after a successful send',
                                            ))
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
                                    ->visible(fn (Get $get): bool => (bool) $get('schema.settings.notifications.enabled'))
                                    ->schema([
                                        TextInput::make('schema.settings.notifications.to')
                                            ->label(FormsLang::get('fields.notifications_to', 'Notify emails'))
                                            ->helperText(FormsLang::get(
                                                'fields.notifications_to_help',
                                                'Who receives the mail (comma-separated). Without at least one address, nothing is sent. In Docker local, mail is caught by Mailpit (UI on the host MAILPIT_UI_PORT).',
                                            ))
                                            ->placeholder('ops@example.com, team@example.com')
                                            ->required(fn (Get $get): bool => (bool) $get('schema.settings.notifications.enabled'))
                                            ->validationMessages([
                                                'required' => FormsLang::get(
                                                    'fields.notifications_to_required',
                                                    'Add at least one recipient email when notifications are enabled.',
                                                ),
                                            ])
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
                IconColumn::make('schema.settings.icon')
                    ->label(FormsLang::get('fields.icon_short', 'Icon'))
                    ->icon(fn (Form $record): Heroicon => FormIcons::resolve(
                        is_string($record->settings()['icon'] ?? null) ? (string) $record->settings()['icon'] : null,
                    ) ?? Heroicon::OutlinedClipboardDocumentList)
                    ->color('gray'),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->searchable()->copyable(),
                TranslationLocaleColumn::make(static::class),
                IconColumn::make('enabled')->boolean(),
                IconColumn::make('schema.settings.available_in_editor')
                    ->label(FormsLang::get('fields.available_in_editor_short', 'Editor'))
                    ->boolean()
                    ->getStateUsing(fn (Form $record): bool => $record->availableInEditor()),
                IconColumn::make('schema.settings.fillable_in_admin')
                    ->label(FormsLang::get('fields.fillable_in_admin_short', 'Admin fill'))
                    ->boolean()
                    ->getStateUsing(fn (Form $record): bool => $record->fillableInAdmin()),
                TextColumn::make('submissions_count')
                    ->label(FormsLang::get('fields.submissions_count', 'Submissions'))
                    ->state(fn (Form $record): int => FormAvailability::passedSubmissionCount($record))
                    ->description(function (Form $record): ?string {
                        $locales = $record->otherTranslationLocaleCodes();
                        if ($locales === []) {
                            return null;
                        }

                        return implode(' · ', $record->translationLocaleCodes());
                    })
                    ->sortable(false),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('fill')
                        ->label(FormsLang::get('fill.open', 'Fill'))
                        ->icon('heroicon-o-pencil-square')
                        ->url(fn (Form $record): string => FillForm::getUrl(['record' => $record]))
                        ->visible(fn (Form $record): bool => $record->fillableInAdmin()),
                    CreateFormTranslationAction::make(),
                    DeleteFormTranslationsAction::make(fromTable: true),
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
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->iconButton()
                    ->tooltip(FormsLang::get('actions.actions', 'Actions')),
            ])
            ->recordActionsColumnLabel(null)
            ->filters([
                static::translationLocaleFilter(),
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
     * Apply a DummyJSON (or pack) template onto Create Form state.
     */
    public static function applyTemplateToFormState(?string $templateId, Set $set): void
    {
        if ($templateId === null || $templateId === '') {
            return;
        }

        $tpl = FormTemplateCatalog::find($templateId);
        if ($tpl === null) {
            return;
        }

        $expanded = FormTemplateCatalog::expandForm($tpl);
        $nested = FormBuilderComposition::nestForAdmin($expanded['schema']);

        $set('name', $expanded['name']);
        $set('slug', $expanded['slug']);
        $set('description', $expanded['description']);
        $set('locale', 'en');
        $set('schema', $nested);
    }

    /**
     * Re-render only the Builder preview after field/repeater changes
     * (partial Livewire update — avoids waiting for a full form re-render).
     */
    public static function refreshBuilderPreview(Field $component): void
    {
        $livewire = $component->getLivewire();
        if (is_object($livewire) && method_exists($livewire, 'vformsInvalidateBuilderPreviewCache')) {
            $livewire->vformsInvalidateBuilderPreviewCache();
        }

        $root = $component->getRootContainer();
        $flat = $root->getFlatComponents(withActions: false, withHidden: true, withAbsoluteKeys: true);

        foreach ($flat as $key => $child) {
            if (! $child instanceof Placeholder) {
                continue;
            }

            $name = method_exists($child, 'getName') ? (string) $child->getName() : '';
            $childKey = (string) ($child->getKey(isAbsolute: false) ?? '');
            $absoluteKey = is_string($key) ? $key : '';

            if (
                $name === 'builder_preview'
                || $childKey === 'vformsBuilderPreview'
                || $childKey === 'builder_preview'
                || str_ends_with($absoluteKey, 'vformsBuilderPreview')
                || str_ends_with($absoluteKey, 'builder_preview')
            ) {
                $child->partiallyRender();

                return;
            }
        }

        // Fallback: absolute key from Placeholder::key()
        $preview = $component->getLivewire()->getSchemaComponent('vformsBuilderPreview', withHidden: true)
            ?? $component->getLivewire()->getSchemaComponent('builder_preview', withHidden: true);

        $preview?->partiallyRender();
    }

    /**
     * Fields from the Builder tab.
     *
     * Filament Get absolute paths must include the Livewire `data.` prefix; relative
     * `../` depth differs between check meta and nested rule rows.
     *
     * @return list<array<string, mixed>>
     */
    public static function schemaFieldsFromGet(Get $get): array
    {
        $schemaCandidates = [
            $get('/data.schema'),
            $get('/schema'),
        ];

        foreach ($schemaCandidates as $schema) {
            if (! is_array($schema)) {
                continue;
            }
            $fields = FormBuilderComposition::collectFields($schema);
            if ($fields !== []) {
                return $fields;
            }
        }

        $pathSets = [
            // From a rule row: data.schema.checks.{i}.rules.{j}
            [
                'fields' => $get('../../../../fields'),
                'builder_fields' => $get('../../../../builder_fields'),
                'builder_sections' => $get('../../../../builder_sections'),
            ],
            // From check meta (trigger_fields): data.schema.checks.{i}
            [
                'fields' => $get('../../fields'),
                'builder_fields' => $get('../../builder_fields'),
                'builder_sections' => $get('../../builder_sections'),
            ],
            // Absolute with Livewire data prefix
            [
                'fields' => $get('/data.schema.fields'),
                'builder_fields' => $get('/data.schema.builder_fields'),
                'builder_sections' => $get('/data.schema.builder_sections'),
            ],
        ];

        foreach ($pathSets as $paths) {
            $fields = FormBuilderComposition::collectFields($paths);
            if ($fields !== []) {
                return $fields;
            }
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    public static function checkOperandSelectOptions(Get $get, mixed $current = null): array
    {
        $fields = self::schemaFieldsFromGet($get);

        /** @var DataSourceManager $manager */
        $manager = app(DataSourceManager::class);

        $options = CheckTokenSuggestions::labeledForSchemaFields(
            $fields,
            static fn (string $sourceKey): array => $manager->suggestMetaKeysForSource($sourceKey),
        );

        self::ensureCurrentOption($options, $current, $fields);

        return $options;
    }

    /**
     * Right operand: tokens and/or numeric literals (e.g. training level ≥ 1).
     *
     * @return array<string, string>
     */
    public static function checkRightSelectOptions(Get $get, mixed $operator = null, mixed $current = null): array
    {
        if (Comparison::requiresNumericRight($operator)) {
            return self::checkNumericRightOptions($operator, $current);
        }

        $options = self::checkOperandSelectOptions($get, $current);

        // Common comparison literals (stored as strings so Select keys match).
        foreach ([0, 1, 2, 3, 4, 5, 10] as $n) {
            $key = (string) $n;
            if (! array_key_exists($key, $options)) {
                $options[$key] = $key;
            }
        }

        self::ensureCurrentOption($options, $current, self::schemaFieldsFromGet($get));

        return $options;
    }

    /**
     * @param  array<string, string>  $options
     * @param  list<array<string, mixed>>  $fields
     */
    private static function ensureCurrentOption(array &$options, mixed $current, array $fields = []): void
    {
        if (! filled($current) || is_array($current)) {
            return;
        }

        $key = is_bool($current)
            ? ($current ? '1' : '0')
            : (is_scalar($current) ? (string) $current : '');

        if ($key === '' || array_key_exists($key, $options)) {
            return;
        }

        $options[$key] = CheckTokenSuggestions::labelForToken($key, $fields);
    }

    /**
     * @return array<string, string>
     */
    public static function checkOperatorSelectOptions(mixed $current = null): array
    {
        $options = [];
        foreach (Comparison::selectOptionsFor($current) as $key => $label) {
            $options[$key] = FormsLang::get('operators.' . $key, $label);
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function checkNumericRightOptions(mixed $operator, mixed $current = null): array
    {
        $unit = match (Comparison::normalizeOperator($operator)) {
            'within_weeks', 'not_within_weeks' => FormsLang::get('checks.unit_weeks', 'weeks'),
            'within_months', 'not_within_months' => FormsLang::get('checks.unit_months', 'months'),
            default => FormsLang::get('checks.unit_days', 'days'),
        };

        $options = [];
        foreach ([1, 3, 7, 14, 30, 60, 90, 180, 365] as $n) {
            $options[(string) $n] = FormsLang::get(
                'checks.numeric_right',
                ':n :unit',
                ['n' => $n, 'unit' => $unit],
            );
        }

        self::ensureCurrentOption($options, $current);

        return $options;
    }

    /**
     * Autocomplete tokens for Checks / gates Left & Right (list of token strings).
     *
     * @return list<string>
     */
    public static function checkOperandTokenSuggestions(Get $get): array
    {
        return array_keys(self::checkOperandSelectOptions($get));
    }

    /**
     * Nest flat schema for the Builder tab (Edit / Create fill).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function mutateSchemaBeforeFill(array $data): array
    {
        $schema = array_replace_recursive(
            FormSchemaDefaults::schema(),
            is_array($data['schema'] ?? null) ? $data['schema'] : [],
        );

        // Migrate legacy checks → rules AST when opening the admin form
        if ((! isset($schema['rules']) || $schema['rules'] === []) && is_array($schema['checks'] ?? null)) {
            $schema['rules'] = FormRuleAst::fromSchema(['checks' => $schema['checks']]);
        }
        $schema['rules'] = FormRuleAst::normalizeList($schema['rules'] ?? []);
        unset($schema['checks']);

        $data['schema'] = FormBuilderComposition::nestForAdmin($schema);

        return $data;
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
        $data['schema'] = FormBuilderComposition::flattenFromAdmin($data['schema']);

        $data['schema']['settings']['icon'] = FormIcons::normalize(
            is_string($data['schema']['settings']['icon'] ?? null)
                ? (string) $data['schema']['settings']['icon']
                : null,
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

                $visibility = is_array($field['visibility'] ?? null) ? $field['visibility'] : null;
                if ($visibility !== null) {
                    $rules = is_array($visibility['rules'] ?? null) ? $visibility['rules'] : [];
                    $data['schema']['fields'][$i]['visibility'] = [
                        'mode' => (string) ($visibility['mode'] ?? 'always'),
                        'logic' => strtolower((string) ($visibility['logic'] ?? 'and')) === 'or' ? 'or' : 'and',
                        // Filament repeaters use UUID keys — persist as a list for runtime Array.isArray.
                        'rules' => array_values(array_filter(
                            $rules,
                            static fn (mixed $rule): bool => is_array($rule) && filled($rule['field'] ?? null),
                        )),
                    ];
                }
            }
        }

        // Form rules AST (IF → THEN) — single source of truth; drop legacy checks
        $rules = FormRuleAst::normalizeList($data['schema']['rules'] ?? []);
        if ($rules === [] && is_array($data['schema']['checks'] ?? null)) {
            foreach ($data['schema']['checks'] as $legacy) {
                if (is_array($legacy)) {
                    $rules[] = FormRuleAst::fromLegacyCheck($legacy);
                }
            }
        }
        $data['schema'] = FormRuleAst::putIntoSchema($data['schema'], $rules);

        // Builder field.gate → field_gate_* AST rules
        $data['schema'] = FormGatePresets::mergeFieldGatesIntoSchema($data['schema']);

        return $data;
    }

    public static function fieldSupportsOptionalValidation(mixed $type): bool
    {
        return FormFieldEditorSchema::fieldSupportsOptionalValidation($type);
    }
}
