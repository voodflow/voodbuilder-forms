<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Filament\Forms\TokenPicker;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Models\FormDataSource;
use Voodflow\Vforms\Support\Comparison;
use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;
use Voodflow\Vforms\Support\FormComposableArchitecture;
use Voodflow\Vforms\Support\FormIcons;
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

    public static function fieldSupportsDisplayTemplate(mixed $type): bool
    {
        return in_array((string) $type, [
            'text', 'email', 'textarea', 'password', 'url', 'tel', 'phone',
            'search', 'number', 'hidden', 'verify',
        ], true);
    }

    /**
     * @param  array<string, string>  $extraOptions
     */
    private static function withTokenPicker(Field $field, array $extraOptions = [], string $actionName = 'insert_token'): Field
    {
        return TokenPicker::attach($field, extraOptions: $extraOptions, actionName: $actionName);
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
                        ->options(fn (): array => FormIcons::fieldTypeSelectOptions())
                        ->allowHtml()
                        ->searchable()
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
                        ->prefixIcon(Heroicon::OutlinedCheckCircle)
                        ->prefixIconColor('success')
                        ->extraInputAttributes([
                            'class' => 'fi-fo-verify-msg-ok !border-green-500/70 !text-green-700 dark:!text-green-400',
                        ])
                        ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true)
                            && ($get('type') !== 'tags' || filled($get('verify_label'))))
                        ->columnSpan(6),
                    TextInput::make('verify_error_message')
                        ->label(FormsLang::get('fields.verify_error_message', 'Verify error message'))
                        ->prefixIcon(Heroicon::OutlinedXCircle)
                        ->prefixIconColor('danger')
                        ->extraInputAttributes([
                            'class' => 'fi-fo-verify-msg-err !border-red-500/70 !text-red-700 dark:!text-red-400',
                        ])
                        ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true)
                            && ($get('type') !== 'tags' || filled($get('verify_label'))))
                        ->columnSpan(6),
                    TextInput::make('source_field')
                        ->label(FormsLang::get('fields.source_field', 'Source field (tags)'))
                        ->helperText(FormsLang::get('fields.source_field_help', 'Tags/multi field name'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(4),
                    self::withTokenPicker(
                        TextInput::make('compare_left')
                            ->label(FormsLang::get('fields.compare_left', 'Left value (token)'))
                            ->helperText(FormsLang::get('fields.compare_left_help', 'e.g. {{resolved.x.meta.y}}'))
                            ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                            ->columnSpan(5),
                        actionName: 'insert_compare_left_token',
                    ),
                    TextInput::make('compare_meta')
                        ->label(FormsLang::get('fields.compare_meta', 'Item meta key'))
                        ->helperText(FormsLang::get('fields.compare_meta_help', 'Meta key on each list item (e.g. threshold)'))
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
                        ->default('Item')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpan(2),
                    TextInput::make('column_meta')
                        ->label(FormsLang::get('fields.column_meta', 'Column: meta'))
                        ->default('Meta')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpan(2),
                    TextInput::make('column_result')
                        ->label(FormsLang::get('fields.column_result', 'Column: result'))
                        ->default('Result')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpan(2),
                    Repeater::make('extra_columns')
                        ->label(FormsLang::get('fields.extra_columns', 'Extra columns'))
                        ->helperText(FormsLang::get(
                            'fields.extra_columns_help',
                            'Optional columns between meta and result. Use value_* for pass/fail/bypass text, or value_rules for extra conditions.',
                        ))
                        ->default([])
                        ->compact()
                        ->collapsible()
                        ->schema([
                            TextInput::make('label')
                                ->label(FormsLang::get('fields.extra_column_label', 'Header'))
                                ->required()
                                ->columnSpan(12),
                            self::withTokenPicker(
                                TextInput::make('value')
                                    ->label(FormsLang::get('fields.extra_column_value', 'Default value (token)'))
                                    ->helperText(FormsLang::get(
                                        'fields.extra_column_value_help',
                                        'Fallback when status-specific text is empty. Tokens: {{resolved…}}, {{left}}, {{item.meta.*}}',
                                    ))
                                    ->columnSpan(12),
                                TokenPicker::comparisonExtras(),
                                'insert_extra_col_value_token',
                            ),
                            self::withTokenPicker(
                                TextInput::make('value_pass')
                                    ->label(FormsLang::get('fields.extra_column_value_pass', 'When pass'))
                                    ->columnSpan(4),
                                TokenPicker::comparisonExtras(),
                                'insert_extra_col_pass_token',
                            ),
                            self::withTokenPicker(
                                TextInput::make('value_fail')
                                    ->label(FormsLang::get('fields.extra_column_value_fail', 'When fail'))
                                    ->columnSpan(4),
                                TokenPicker::comparisonExtras(),
                                'insert_extra_col_fail_token',
                            ),
                            self::withTokenPicker(
                                TextInput::make('value_bypass')
                                    ->label(FormsLang::get('fields.extra_column_value_bypass', 'When bypass'))
                                    ->columnSpan(4),
                                TokenPicker::comparisonExtras(),
                                'insert_extra_col_bypass_token',
                            ),
                            Repeater::make('value_rules')
                                ->label(FormsLang::get('fields.extra_column_value_rules', 'Conditional texts'))
                                ->helperText(FormsLang::get(
                                    'fields.extra_column_value_rules_help',
                                    'Optional. Matching rules append (or replace) the status text — reusable for expiry, flags, etc.',
                                ))
                                ->default([])
                                ->compact()
                                ->collapsible()
                                ->schema([
                                    self::withTokenPicker(
                                        TextInput::make('left')
                                            ->label(FormsLang::get('fields.extra_column_rule_left', 'Left (token)'))
                                            ->required()
                                            ->columnSpan(5),
                                        TokenPicker::comparisonExtras(),
                                        'insert_extra_rule_left_token',
                                    ),
                                    Select::make('operator')
                                        ->label(FormsLang::get('fields.comparison_operator', 'Operator'))
                                        ->options(fn (): array => Comparison::selectOptions())
                                        ->default('is_false')
                                        ->native(false)
                                        ->searchable()
                                        ->columnSpan(3),
                                    self::withTokenPicker(
                                        TextInput::make('right')
                                            ->label(FormsLang::get('fields.extra_column_rule_right', 'Right'))
                                            ->columnSpan(4),
                                        TokenPicker::comparisonExtras(),
                                        'insert_extra_rule_right_token',
                                    ),
                                    self::withTokenPicker(
                                        TextInput::make('value')
                                            ->label(FormsLang::get('fields.extra_column_rule_value', 'Text if match'))
                                            ->required()
                                            ->columnSpan(6),
                                        TokenPicker::comparisonExtras(),
                                        'insert_extra_rule_value_token',
                                    ),
                                    Select::make('mode')
                                        ->label(FormsLang::get('fields.extra_column_rule_mode', 'Mode'))
                                        ->options([
                                            'append' => FormsLang::get('fields.extra_column_rule_mode_append', 'Append'),
                                            'replace' => FormsLang::get('fields.extra_column_rule_mode_replace', 'Replace'),
                                        ])
                                        ->default('append')
                                        ->native(false)
                                        ->columnSpan(3),
                                    TextInput::make('when_status')
                                        ->label(FormsLang::get('fields.extra_column_rule_when_status', 'Only when status'))
                                        ->helperText(FormsLang::get(
                                            'fields.extra_column_rule_when_status_help',
                                            'Empty = any. Or pass, fail, bypass (comma-separated).',
                                        ))
                                        ->placeholder('fail,bypass')
                                        ->columnSpan(3),
                                ])
                                ->columns(12)
                                ->addActionLabel(FormsLang::get('actions.add_rule', 'Add rule'))
                                ->columnSpanFull(),
                        ])
                        ->columns(12)
                        ->addActionLabel(FormsLang::get('actions.add_column', 'Add column'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpanFull(),
                    TextInput::make('result_pass')
                        ->label(FormsLang::get('fields.result_pass', 'Result when pass'))
                        ->default('OK')
                        ->helperText(FormsLang::get('fields.result_pass_help', 'Tokens allowed'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(6),
                    TextInput::make('result_fail')
                        ->label(FormsLang::get('fields.result_fail', 'Result when fail'))
                        ->default('Fail')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(6),
                    self::withTokenPicker(
                        Textarea::make('row_pass')
                            ->label(FormsLang::get('fields.row_pass', 'Full row when pass (list mode)'))
                            ->rows(2)
                            ->helperText(FormsLang::get('fields.row_pass_help', 'Tokens: {{item.label}}, {{item.meta.*}}, {{left}}, {{right}}'))
                            ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'list')
                            ->columnSpan(6),
                        TokenPicker::comparisonExtras(),
                        'insert_row_pass_token',
                    ),
                    self::withTokenPicker(
                        Textarea::make('row_fail')
                            ->label(FormsLang::get('fields.row_fail', 'Full row when fail (list mode)'))
                            ->rows(2)
                            ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'list')
                            ->columnSpan(6),
                        TokenPicker::comparisonExtras(),
                        'insert_row_fail_token',
                    ),
                    TextInput::make('empty_text')
                        ->label(FormsLang::get('fields.empty_text', 'Empty state text'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpanFull(),
                ]),
            ]);
    }

    private static function visibilityTab(): Tab
    {
        // Nested under field.visibility via Group statePath (dotted visibility.rules Repeater breaks Add).
        // Logic/rules must be siblings of `mode` — a nested Group made `$get('mode')` miss the value
        // so PHP visible() always hid them. Prefer PHP visible on siblings (not visibleJs on Repeater).
        // Custom addAction: do not bubble afterStateUpdated to the parent fields Repeater.
        $isConditional = fn (Get $get): bool => in_array((string) $get('mode'), ['when', 'unless'], true);

        return Tab::make(FormsLang::get('field_tabs.visibility', 'Visibility'))
            ->icon('heroicon-o-eye')
            ->schema([
                Group::make([
                    Select::make('mode')
                        ->label(FormsLang::get('fields.visibility_mode', 'Visibility'))
                        ->options([
                            'always' => FormsLang::get('fields.visibility_always', 'Always'),
                            'when' => FormsLang::get('fields.visibility_when', 'When rules match'),
                            'unless' => FormsLang::get('fields.visibility_unless', 'Unless rules match'),
                        ])
                        ->default('always')
                        ->live()
                        ->native(false)
                        ->afterStateUpdated(function (Select $component): void {
                            // Re-render this visibility group so sibling visible() logic/rules appear.
                            $component->getContainer()->getParentComponent()?->partiallyRender();
                        })
                        ->helperText(FormsLang::get('fields.visibility_mode_help', 'Conditional fields — no Dynamic needed')),
                    Select::make('logic')
                        ->label(FormsLang::get('fields.visibility_logic', 'Logic'))
                        ->options([
                            'and' => FormsLang::get('checks.logic_and', 'All rules (AND)'),
                            'or' => FormsLang::get('checks.logic_or', 'Any rule (OR)'),
                        ])
                        ->default('and')
                        ->native(false)
                        ->visible($isConditional)
                        ->dehydratedWhenHidden()
                        ->helperText(FormsLang::get(
                            'fields.visibility_logic_help',
                            'Used when Visibility is When / Unless rules match',
                        )),
                    Repeater::make('rules')
                        ->label(FormsLang::get('fields.visibility_rules', 'Rules'))
                        ->helperText(FormsLang::get(
                            'fields.visibility_rules_help',
                            'Field / operator / value — same idea as Checks. Use a field name or a token path.',
                        ))
                        ->default([])
                        ->defaultItems(0)
                        ->compact()
                        ->collapsible()
                        ->reorderable()
                        ->visible($isConditional)
                        ->dehydratedWhenHidden()
                        ->addActionLabel(FormsLang::get('actions.add_rule', 'Add rule'))
                        ->addAction(function (Action $action): Action {
                            return $action->action(function (Repeater $component): void {
                                $newUuid = $component->generateUuid();
                                $items = $component->getRawState();
                                if (! is_array($items)) {
                                    $items = [];
                                }

                                if ($newUuid) {
                                    $items[$newUuid] = [];
                                } else {
                                    $items[] = [];
                                }

                                $component->rawState($items);
                                $component->getChildSchema($newUuid ?? array_key_last($items))->fill();
                                $component->collapsed(false, shouldMakeComponentCollapsible: false);
                                // Avoid bubbling to parent fields Repeater (preview / schema cache wipe).
                                $component->callAfterStateUpdated(shouldBubbleToParents: false);
                                $component->partiallyRender();
                            });
                        })
                        ->schema([
                            Select::make('field')
                                ->label(FormsLang::get('fields.visibility_rule_field', 'Field'))
                                ->options(fn (Get $get, mixed $state): array => self::visibilityOperandOptions($get, $state))
                                ->searchable()
                                ->required()
                                ->native(false)
                                ->columnSpan(5),
                            Select::make('operator')
                                ->label(FormsLang::get('fields.check_operator', 'Operator'))
                                ->options(fn (): array => FormResource::checkOperatorSelectOptions())
                                ->default('eq')
                                ->required()
                                ->native(false)
                                ->searchable()
                                ->columnSpan(3),
                            TextInput::make('value')
                                ->label(FormsLang::get('fields.visibility_rule_value', 'Value'))
                                ->helperText(FormsLang::get(
                                    'fields.visibility_rule_value_help',
                                    'Leave empty for is true / is false / is null…',
                                ))
                                ->columnSpan(4),
                        ])
                        ->columns(12),
                ])
                    ->statePath('visibility')
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Field names + keep any existing token (resolved.*, {{…}}) so seed rules still edit.
     *
     * @return array<string, string>
     */
    private static function visibilityOperandOptions(Get $get, mixed $current = null): array
    {
        $out = [];
        foreach (FormResource::schemaFieldsFromGet($get) as $field) {
            if (! is_array($field)) {
                continue;
            }
            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $label = trim((string) ($field['label'] ?? ''));
            $out[$name] = $label !== '' ? $label : $name;
        }

        if (is_string($current) && $current !== '' && ! array_key_exists($current, $out)) {
            $out[$current] = $current;
        }

        return $out;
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
                    Select::make('ui')
                        ->label(FormsLang::get('fields.ui', 'Presentation'))
                        ->options([
                            '' => FormsLang::get('fields.ui_default', 'Default'),
                            'info' => FormsLang::get('fields.ui_info', 'Info box (read-only look)'),
                        ])
                        ->nullable()
                        ->native(false)
                        ->helperText(FormsLang::get(
                            'fields.ui_help',
                            'Info = muted read-only style (ideal with a display template).',
                        ))
                        ->visible(fn (Get $get): bool => self::fieldSupportsDisplayTemplate($get('type'))
                            && ! in_array((string) $get('type'), ['hidden', 'verify'], true))
                        ->columnSpan(6),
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
                        ->columnSpan(6),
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
                    self::withTokenPicker(
                        Textarea::make('display_template')
                            ->label(FormsLang::get('fields.display_template', 'Display template'))
                            ->helperText(FormsLang::get(
                                'fields.display_template_help',
                                'Tags + optional conditionals. Line breaks become spaces. Example: {{#if resolved.x.meta.status eq expired}}expired{{else}}ok{{/if}}. Use the tag icon to copy paths.',
                            ))
                            ->rows(4)
                            ->dehydratedWhenHidden()
                            ->visible(fn (Get $get): bool => self::fieldSupportsDisplayTemplate($get('type')))
                            ->columnSpanFull(),
                        actionName: 'insert_display_token',
                    ),
                ]),
            ]);
    }
}
