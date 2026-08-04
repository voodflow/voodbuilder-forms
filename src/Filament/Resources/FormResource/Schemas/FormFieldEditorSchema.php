<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Models\FormDataSource;
use Voodflow\Vforms\Support\Comparison;
use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;
use Voodflow\Vforms\Support\FormComposableArchitecture;
use Voodflow\Vforms\Support\FormsLang;

/**
 * Nested field editor (General / Validation / Data / Visibility / Design) for Builder fields.
 */
final class FormFieldEditorSchema
{
    /**
     * @return array<int, Tabs>
     */
    public static function components(bool $nestedInSection = false): array
    {
        return [
            Tabs::make('field_editor')
                ->contained(false)
                ->columnSpanFull()
                ->tabs([
                    self::generalTab(),
                    self::validationTab(),
                    self::dataTab(),
                    self::visibilityTab(),
                    self::designTab($nestedInSection),
                ]),
        ];
    }

    /** @deprecated Use fieldSupportsLengthValidation / fieldSupportsUnique */
    public static function fieldSupportsOptionalValidation(mixed $type): bool
    {
        return self::fieldSupportsLengthValidation($type);
    }

    public static function fieldSupportsLengthValidation(mixed $type): bool
    {
        return in_array((string) $type, [
            'text', 'email', 'textarea', 'password', 'url', 'tel', 'phone',
            'search', 'number', 'verify',
        ], true);
    }

    public static function fieldSupportsUnique(mixed $type): bool
    {
        return in_array((string) $type, [
            'text', 'email', 'textarea', 'password', 'url', 'tel', 'phone',
            'search', 'number', 'verify',
        ], true);
    }

    public static function fieldSupportsPlaceholder(mixed $type): bool
    {
        return ! in_array((string) $type, [
            'checkbox', 'hidden', 'heading', 'html', 'comparison_list',
            'file', 'signature', 'radio',
        ], true);
    }

    private static function usesDataSourceUi(callable $get): bool
    {
        $type = (string) ($get('type') ?? '');

        return $type === 'verify'
            || (
                (bool) $get('dynamic_enabled')
                && filled($type)
                && app(FieldTypeRegistry::class)->supportsDataSource($type)
            );
    }

    private static function generalTab(): Tab
    {
        return Tab::make(FormsLang::get('field_tabs.general', 'General'))
            ->icon('heroicon-o-information-circle')
            ->schema([
                Grid::make(12)->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(64)
                        ->columnSpan(4),
                    TextInput::make('label')
                        ->required()
                        ->maxLength(120)
                        ->columnSpan(4),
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

                            if (! self::fieldSupportsLengthValidation($state)) {
                                $set('min_length', null);
                                $set('max_length', null);
                            }
                            if (! self::fieldSupportsUnique($state)) {
                                $set('unique', false);
                            }

                            $modes = app(FieldTypeRegistry::class)->dataSourceModes((string) $state);
                            if ($modes === []) {
                                if ($state !== 'verify') {
                                    $set('dynamic_enabled', false);
                                }
                                $set('data_source', null);
                                $set('data_source_mode', null);

                                return;
                            }

                            $current = $get('data_source_mode');
                            if (! is_string($current) || ! array_key_exists($current, $modes)) {
                                $set('data_source_mode', array_key_first($modes));
                            }
                        })
                        ->columnSpan(4),
                ]),
            ]);
    }

    private static function validationTab(): Tab
    {
        return Tab::make(FormsLang::get('field_tabs.validation', 'Validation'))
            ->icon('heroicon-o-shield-check')
            ->schema([
                Grid::make(12)->schema([
                    Toggle::make('required')
                        ->label(FormsLang::get('fields.required', 'Required'))
                        ->helperText(FormsLang::get('fields.required_help', 'Must be filled'))
                        ->inline(false)
                        ->columnSpan(3)
                        ->visible(fn (Get $get): bool => ! in_array((string) $get('type'), ['heading', 'html', 'comparison_list', 'hidden'], true)),
                    Toggle::make('unique')
                        ->label(FormsLang::get('fields.unique', 'Unique values only'))
                        ->helperText(FormsLang::get('fields.unique_help', 'No duplicate values'))
                        ->inline(false)
                        ->default(false)
                        ->visible(fn (Get $get): bool => self::fieldSupportsUnique($get('type')))
                        ->columnSpan(3),
                    TextInput::make('min_length')
                        ->label(FormsLang::get('fields.min_length', 'Minimum length'))
                        ->helperText(FormsLang::get('fields.min_length_help', 'Min characters'))
                        ->numeric()
                        ->minValue(1)
                        ->placeholder('3')
                        ->visible(fn (Get $get): bool => self::fieldSupportsLengthValidation($get('type')))
                        ->columnSpan(3),
                    TextInput::make('max_length')
                        ->label(FormsLang::get('fields.max_length', 'Maximum length'))
                        ->helperText(FormsLang::get('fields.max_length_help', 'Max characters'))
                        ->numeric()
                        ->minValue(1)
                        ->placeholder('255')
                        ->visible(fn (Get $get): bool => self::fieldSupportsLengthValidation($get('type')))
                        ->columnSpan(3),
                ]),
            ]);
    }

    private static function dataTab(): Tab
    {
        return Tab::make(FormsLang::get('field_tabs.data', 'Data'))
            ->icon('heroicon-o-circle-stack')
            ->schema([
                Grid::make(12)->schema([
                    Placeholder::make('data_static_hint')
                        ->hiddenLabel()
                        ->content(new HtmlString(
                            '<p class="text-sm text-gray-500 dark:text-gray-400">'
                            .e(FormsLang::get('field_tabs.data_static_hint', 'This type has no data source. Use the Visibility tab for conditional fields.'))
                            .'</p>'
                        ))
                        ->visible(fn (callable $get): bool => filled($get('type'))
                            && ! app(FieldTypeRegistry::class)->supportsDataSource((string) $get('type'))
                            && ! in_array((string) $get('type'), ['verify', 'tags', 'comparison_list'], true))
                        ->columnSpanFull(),
                    Toggle::make('dynamic_enabled')
                        ->label(FormsLang::get('fields.dynamic', 'Dynamic'))
                        ->helperText(FormsLang::get('fields.dynamic_help', 'Bind a data source'))
                        ->dehydrated(false)
                        ->live()
                        ->default(false)
                        ->afterStateHydrated(function (Toggle $component, mixed $state, callable $get): void {
                            $hasDynamic = filled($get('data_source'))
                                || (is_array($get('fill_map')) && $get('fill_map') !== [])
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
                        })
                        ->visible(fn (callable $get): bool => $get('type') !== 'verify'
                            && filled($get('type'))
                            && app(FieldTypeRegistry::class)->supportsDataSource((string) $get('type')))
                        ->columnSpan(2),
                    Select::make('data_source')
                        ->label(FormsLang::get('fields.data_source', 'Data source'))
                        ->options(fn (): array => FormDataSource::query()->orderBy('name')->pluck('name', 'slug')->all())
                        ->searchable()
                        ->nullable()
                        ->visible(fn (callable $get): bool => self::usesDataSourceUi($get))
                        ->columnSpan(5),
                    Select::make('data_source_mode')
                        ->label(FormsLang::get('fields.data_source_mode', 'Mode'))
                        ->options(fn (callable $get): array => app(FieldTypeRegistry::class)->dataSourceModes((string) $get('type')))
                        ->nullable()
                        ->native(false)
                        ->visible(fn (callable $get): bool => self::usesDataSourceUi($get))
                        ->columnSpan(5),
                    KeyValue::make('fill_map')
                        ->label(FormsLang::get('fields.fill_map', 'Fill other fields'))
                        ->helperText(FormsLang::get('fields.fill_map_help', 'Target field → meta key'))
                        ->visible(fn (callable $get): bool => self::usesDataSourceUi($get) && filled($get('data_source')))
                        ->dehydrated(true)
                        ->columnSpanFull(),
                    TextInput::make('verify_label')
                        ->label(FormsLang::get('fields.verify_label', 'Verify button label'))
                        ->default(fn (callable $get): string => $get('type') === 'tags' ? '' : 'Check')
                        ->helperText(FormsLang::get('fields.verify_label_tags_help', 'Tags: empty = no button'))
                        ->live(onBlur: true)
                        ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true))
                        ->columnSpan(4),
                    Toggle::make('verify_run_checks')
                        ->label(FormsLang::get('fields.verify_run_checks', 'Run checks after verify'))
                        ->default(true)
                        ->inline(false)
                        ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true)
                            && ($get('type') !== 'tags' || filled($get('verify_label'))))
                        ->columnSpan(4),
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
                        ->helperText(FormsLang::get('fields.source_field_help', 'Tags/multi field name'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(4),
                    TextInput::make('compare_left')
                        ->label(FormsLang::get('fields.compare_left', 'Left value (token)'))
                        ->helperText(FormsLang::get('fields.compare_left_help', 'e.g. {{resolved.x.meta.y}}'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(5),
                    TextInput::make('compare_meta')
                        ->label(FormsLang::get('fields.compare_meta', 'Item meta key'))
                        ->default('required_level')
                        ->helperText(FormsLang::get('fields.compare_meta_help', 'Meta key per item'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(3),
                    Select::make('operator')
                        ->label(FormsLang::get('fields.comparison_operator', 'Operator'))
                        ->options(fn (): array => Comparison::selectOptions())
                        ->default('gte')
                        ->native(false)
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(3),
                    Select::make('display')
                        ->label(FormsLang::get('fields.comparison_display', 'Display'))
                        ->options([
                            'table' => FormsLang::get('fields.comparison_display_table', 'Table (columns)'),
                            'list' => FormsLang::get('fields.comparison_display_list', 'List (full row)'),
                        ])
                        ->default('table')
                        ->native(false)
                        ->live()
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(3),
                    TextInput::make('column_item')
                        ->label(FormsLang::get('fields.column_item', 'Column: item'))
                        ->default('Locale')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpan(2),
                    TextInput::make('column_meta')
                        ->label(FormsLang::get('fields.column_meta', 'Column: meta'))
                        ->default('Livello richiesto')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpan(2),
                    TextInput::make('column_result')
                        ->label(FormsLang::get('fields.column_result', 'Column: result'))
                        ->default('Esito')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpan(2),
                    Repeater::make('extra_columns')
                        ->label(FormsLang::get('fields.extra_columns', 'Extra columns'))
                        ->helperText(FormsLang::get(
                            'fields.extra_columns_help',
                            'Optional columns between required level and result (e.g. student / teacher level)',
                        ))
                        ->default([])
                        ->compact()
                        ->schema([
                            TextInput::make('label')
                                ->label(FormsLang::get('fields.extra_column_label', 'Header'))
                                ->required()
                                ->columnSpan(4),
                            TextInput::make('value')
                                ->label(FormsLang::get('fields.extra_column_value', 'Value (token)'))
                                ->helperText(FormsLang::get(
                                    'fields.extra_column_value_help',
                                    '{{resolved…}}, {{left}}, {{item.meta.*}}',
                                ))
                                ->required()
                                ->columnSpan(8),
                        ])
                        ->columns(12)
                        ->addActionLabel(FormsLang::get('actions.add_column', 'Add column'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpanFull(),
                    TextInput::make('result_pass')
                        ->label(FormsLang::get('fields.result_pass', 'Result when pass'))
                        ->default('può accedere')
                        ->helperText(FormsLang::get('fields.result_pass_help', 'Tokens allowed'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(6),
                    TextInput::make('result_fail')
                        ->label(FormsLang::get('fields.result_fail', 'Result when fail'))
                        ->default('non può accedere')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(6),
                    Textarea::make('row_pass')
                        ->label(FormsLang::get('fields.row_pass', 'Full row when pass (list mode)'))
                        ->rows(2)
                        ->helperText(FormsLang::get('fields.row_pass_help', 'Tokens: {{item.label}}, {{item.meta.*}}, {{left}}, {{right}}'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'list')
                        ->columnSpan(6),
                    Textarea::make('row_fail')
                        ->label(FormsLang::get('fields.row_fail', 'Full row when fail (list mode)'))
                        ->rows(2)
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'list')
                        ->columnSpan(6),
                    TextInput::make('empty_text')
                        ->label(FormsLang::get('fields.empty_text', 'Empty state text'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpanFull(),
                ]),
            ]);
    }

    private static function visibilityTab(): Tab
    {
        return Tab::make(FormsLang::get('field_tabs.visibility', 'Visibility'))
            ->icon('heroicon-o-eye')
            ->schema([
                Grid::make(12)->schema([
                    Select::make('visibility.mode')
                        ->label(FormsLang::get('fields.visibility_mode', 'Visibility'))
                        ->options([
                            'always' => FormsLang::get('fields.visibility_always', 'Always'),
                            'when' => FormsLang::get('fields.visibility_when', 'When rules match'),
                            'unless' => FormsLang::get('fields.visibility_unless', 'Unless rules match'),
                        ])
                        ->default('always')
                        ->live()
                        ->native(false)
                        ->helperText(FormsLang::get('fields.visibility_mode_help', 'Conditional fields — no Dynamic needed'))
                        ->columnSpan(4),
                    Textarea::make('visibility.rules_summary')
                        ->label(FormsLang::get('fields.visibility_rules', 'Visibility rules (JSON)'))
                        ->helperText(FormsLang::get('fields.visibility_rules_help', 'JSON rules array — see manual'))
                        ->rows(4)
                        ->formatStateUsing(function (mixed $state, Get $get): string {
                            $rules = $get('visibility.rules');
                            if (is_array($rules) && $rules !== []) {
                                return (string) (json_encode($rules, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '');
                            }

                            return is_string($state) ? $state : '';
                        })
                        ->dehydrateStateUsing(function (mixed $state, Set $set): mixed {
                            if (! is_string($state) || trim($state) === '') {
                                $set('visibility.rules', []);

                                return null;
                            }
                            $decoded = json_decode($state, true);
                            $set('visibility.rules', is_array($decoded) ? $decoded : []);

                            return null;
                        })
                        ->visible(fn (Get $get): bool => in_array(
                            (string) ($get('visibility.mode') ?? 'always'),
                            ['when', 'unless'],
                            true,
                        ))
                        // Hidden "always" must not dehydrate an empty summary and wipe rules.
                        ->dehydrated(fn (Get $get): bool => in_array(
                            (string) ($get('visibility.mode') ?? 'always'),
                            ['when', 'unless'],
                            true,
                        ))
                        ->columnSpan(8),
                ]),
            ]);
    }

    private static function designTab(bool $nestedInSection = false): Tab
    {
        return Tab::make(FormsLang::get('field_tabs.design', 'Design'))
            ->icon('heroicon-o-paint-brush')
            ->schema([
                Grid::make(12)->schema([
                    TextInput::make('placeholder')
                        ->visible(fn (Get $get): bool => self::fieldSupportsPlaceholder($get('type')))
                        ->columnSpan(6),
                    TextInput::make('help')
                        ->label(FormsLang::get('fields.help', 'Help / caption'))
                        ->helperText(FormsLang::get('fields.help_help', 'Short text under the field'))
                        ->visible(fn (Get $get): bool => ! in_array((string) $get('type'), ['hidden', 'heading', 'html'], true))
                        ->columnSpan(fn (Get $get): int => self::fieldSupportsPlaceholder($get('type')) ? 6 : 12),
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
                        ->helperText(FormsLang::get('fields.width_help', 'Combine halves/thirds side by side'))
                        ->visible(fn (Get $get): bool => ! in_array((string) $get('type'), ['hidden'], true))
                        ->columnSpan($nestedInSection ? 12 : 6),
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
                        ->helperText(FormsLang::get('fields.step_help', 'From Steps / tabs'))
                        ->visible(fn (Get $get): bool => ! $nestedInSection && (in_array(
                            (string) $get('../../settings.navigation'),
                            [FormComposableArchitecture::NAV_STEPS, FormComposableArchitecture::NAV_TABS],
                            true,
                        ) || filled($get('../../steps'))))
                        ->columnSpan(6),
                ]),
            ]);
    }
}
