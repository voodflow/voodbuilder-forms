<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Voodflow\Vforms\Enums\CheckTrigger;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Support\Comparison;
use Voodflow\Vforms\Support\FormsLang;

/**
 * Checks / gates editor: 50/50 layout with labeled token selects (non-dev friendly).
 */
final class FormChecksEditorSchema
{
    /**
     * @return array<int, Repeater>
     */
    public static function components(): array
    {
        return [
            Repeater::make('schema.checks')
                ->label(FormsLang::get('fields.checks', 'Checks'))
                ->helperText(FormsLang::get(
                    'fields.checks_help',
                    'Pick values from the lists — no need to type tokens by hand',
                ))
                ->default([])
                ->collapsed()
                ->collapsible()
                ->reorderable()
                ->itemLabel(fn (array $state): ?string => $state['label'] ?? $state['id'] ?? null)
                ->schema([
                    Grid::make(12)->schema([
                        Section::make(FormsLang::get('checks.section_meta', 'Check details'))
                            ->compact()
                            ->schema([
                                TextInput::make('id')
                                    ->label(FormsLang::get('fields.check_id', 'Id'))
                                    ->required()
                                    ->maxLength(64),
                                TextInput::make('label')
                                    ->label(FormsLang::get('fields.check_label', 'Label')),
                                Select::make('when')
                                    ->label(FormsLang::get('fields.check_when', 'When'))
                                    ->options(CheckTrigger::options())
                                    ->default(CheckTrigger::OnSubmit->value)
                                    ->native(false),
                                Select::make('logic')
                                    ->label(FormsLang::get('fields.check_logic', 'Logic'))
                                    ->options([
                                        'and' => FormsLang::get('checks.logic_and', 'All rules (AND)'),
                                        'or' => FormsLang::get('checks.logic_or', 'Any rule (OR)'),
                                    ])
                                    ->default('and')
                                    ->native(false),
                                Select::make('on_fail')
                                    ->label(FormsLang::get('fields.check_on_fail', 'On fail'))
                                    ->options([
                                        'block' => FormsLang::get('checks.on_fail_block', 'Block'),
                                        'warn' => FormsLang::get('checks.on_fail_warn', 'Warn'),
                                    ])
                                    ->default('block')
                                    ->native(false),
                                TextInput::make('message')
                                    ->label(FormsLang::get('fields.check_message', 'Message'))
                                    ->columnSpanFull(),
                                Select::make('trigger_fields')
                                    ->label(FormsLang::get('fields.trigger_fields', 'Trigger fields'))
                                    ->helperText(FormsLang::get(
                                        'fields.trigger_fields_help',
                                        'Only when “When” is On field change: list the fields whose edits re-run this check (e.g. matricola + Continua comunque). Leave empty to run on every field change.',
                                    ))
                                    ->multiple()
                                    ->searchable()
                                    ->native(false)
                                    ->options(fn (Get $get): array => self::fieldNameOptions($get))
                                    ->formatStateUsing(function (mixed $state): array {
                                        if (is_array($state)) {
                                            return array_values($state);
                                        }
                                        if (! is_string($state) || trim($state) === '') {
                                            return [];
                                        }

                                        return array_values(array_filter(array_map(
                                            'trim',
                                            explode(',', $state),
                                        ), static fn (string $v): bool => $v !== ''));
                                    })
                                    ->columnSpanFull(),
                            ])
                            ->columns(1)
                            ->columnSpan(['default' => 12, 'lg' => 6]),
                        Section::make(FormsLang::get('checks.section_rules', 'Rules'))
                            ->compact()
                            ->description(FormsLang::get(
                                'checks.section_rules_help',
                                'Compare a value (left) with an operator and optionally a right value',
                            ))
                            ->schema([
                                Repeater::make('rules')
                                    ->hiddenLabel()
                                    ->default([])
                                    ->reorderable()
                                    ->addActionLabel(FormsLang::get('actions.add_rule', 'Add rule'))
                                    ->schema([
                                        Select::make('left')
                                            ->label(FormsLang::get('fields.check_left', 'Value'))
                                            ->required()
                                            ->searchable()
                                            ->native(false)
                                            ->options(fn (Get $get, mixed $state): array => FormResource::checkOperandSelectOptions($get, $state))
                                            ->helperText(FormsLang::get(
                                                'fields.check_token_help',
                                                'Pick from the list (field, lookup meta, today…)',
                                            )),
                                        Select::make('operator')
                                            ->label(FormsLang::get('fields.check_operator', 'Operator'))
                                            ->options(fn (mixed $state): array => FormResource::checkOperatorSelectOptions($state))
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
                                        Select::make('right')
                                            ->label(fn (Get $get): string => Comparison::requiresNumericRight($get('operator'))
                                                ? FormsLang::get('fields.check_right_number', 'Number (N)')
                                                : FormsLang::get('fields.check_right', 'Compare to'))
                                            ->searchable()
                                            ->native(false)
                                            ->options(fn (Get $get, mixed $state): array => FormResource::checkRightSelectOptions(
                                                $get,
                                                $get('operator'),
                                                $state,
                                            ))
                                            ->formatStateUsing(function (mixed $state): ?string {
                                                if ($state === null || $state === '') {
                                                    return null;
                                                }

                                                if (is_bool($state)) {
                                                    return $state ? '1' : '0';
                                                }

                                                return is_scalar($state) ? (string) $state : null;
                                            })
                                            ->dehydrateStateUsing(function (mixed $state): mixed {
                                                if ($state === null || $state === '') {
                                                    return null;
                                                }

                                                // Keep pure integers as int in schema JSON (seeders / engine).
                                                if (is_string($state) && preg_match('/^-?\d+$/', $state) === 1) {
                                                    return (int) $state;
                                                }

                                                return $state;
                                            })
                                            ->getOptionLabelUsing(function (Get $get, mixed $value): ?string {
                                                if ($value === null || $value === '') {
                                                    return null;
                                                }

                                                $options = FormResource::checkRightSelectOptions(
                                                    $get,
                                                    $get('operator'),
                                                    $value,
                                                );
                                                $key = is_scalar($value) ? (string) $value : '';

                                                return $options[$key] ?? $key;
                                            })
                                            ->helperText(fn (Get $get): ?string => match (true) {
                                                Comparison::normalizeOperator($get('operator')) === 'within_days',
                                                Comparison::normalizeOperator($get('operator')) === 'within_weeks',
                                                Comparison::normalizeOperator($get('operator')) === 'within_months'
                                                    => FormsLang::get('fields.check_right_within_help', 'N = horizon from today (pass if the date falls in that window)'),
                                                Comparison::normalizeOperator($get('operator')) === 'not_within_days',
                                                Comparison::normalizeOperator($get('operator')) === 'not_within_weeks',
                                                Comparison::normalizeOperator($get('operator')) === 'not_within_months'
                                                    => FormsLang::get('fields.check_right_not_within_help', 'N = horizon from today (pass if the date is outside that window — use with Warn for “expires soon”)'),
                                                Comparison::requiresNumericRight($get('operator'))
                                                    => FormsLang::get('fields.check_right_number_help', 'e.g. 30 = within the next 30 days'),
                                                default => FormsLang::get(
                                                    'fields.check_right_help',
                                                    'Pick a token or a literal (e.g. 1)',
                                                ),
                                            })
                                            ->visible(fn (Get $get): bool => Comparison::requiresRightOperand($get('operator'))),
                                    ])
                                    ->columns(1),
                            ])
                            ->columnSpan(['default' => 12, 'lg' => 6]),
                    ]),
                ])
                ->addActionLabel(FormsLang::get('actions.add_check', 'Add check'))
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function fieldNameOptions(Get $get): array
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
            // Show the human label; keep name only when label is missing.
            $out[$name] = $label !== '' ? $label : $name;
        }

        return $out;
    }
}
