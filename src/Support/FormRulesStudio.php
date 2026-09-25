<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Filament\Schemas\Components\Utilities\Get;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Support\DataSources\DataSourceManager;
use Voodflow\Vforms\Support\Rules\RuleActionRegistry;

/**
 * View payload for the custom Tailwind rules studio (not Filament form chrome).
 */
final class FormRulesStudio
{
    /**
     * @return array{
     *     rules: list<array<string, mixed>>,
     *     fieldOptions: list<array{value: string, label: string}>,
     *     operatorOptions: list<array{value: string, label: string}>,
     *     valueOptions: list<array{value: string, label: string}>,
     *     fieldLabels: array<string, string>,
     *     schemaFields: list<array<string, mixed>>,
     *     i18n: array<string, string>,
     *     statePath: string,
     *     livewireId: string|null,
     *     locale: string|null
     * }
     */
    public static function viewData(Get $get, mixed $livewire, string $statePath = 'data.schema.rules'): array
    {
        // UI chrome follows the admin/site locale (do NOT force the form locale).
        // Field labels come from the form schema content (IT form → Italian labels, EN → English).
        $raw = $get('schema.rules');
        $rules = FormRuleAst::normalizeList(is_array($raw) ? $raw : []);

        $fields = FormResource::schemaFieldsFromGet($get);
        $fieldLabels = self::fieldLabels($fields);
        $fieldOptions = self::optionsList(FormResource::checkOperandSelectOptions($get));
        $operatorGroups = self::operatorGroups();
        $operatorOptions = self::flatOperatorOptions($operatorGroups);
        $valueOptions = self::optionsList(FormResource::checkRightSelectOptions($get, 'eq'));
        $stepOptions = self::stepOptions($get);

        $livewireId = null;
        if (is_object($livewire) && method_exists($livewire, 'getId')) {
            $livewireId = (string) $livewire->getId();
        }

        return [
            'rules' => $rules,
            'fieldOptions' => $fieldOptions,
            'operatorOptions' => $operatorOptions,
            'operatorGroups' => $operatorGroups,
            'valueOptions' => $valueOptions,
            'fieldLabels' => $fieldLabels,
            'schemaFields' => $fields,
            'stepOptions' => $stepOptions,
            'workflowOptions' => FormRuleWorkflowRunner::workflowSelectOptions(),
            'customActionOptions' => self::customActionOptions(),
            'voodflowEnabled' => VoodflowIntegration::enabled(),
            'i18n' => self::i18n(),
            'statePath' => $statePath,
            'livewireId' => $livewireId,
            'locale' => self::formLocale($livewire),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function i18n(): array
    {
        return [
            'title' => FormsLang::get('rules.panel_label', 'Form rules'),
            'help' => FormsLang::get('rules.panel_help', 'Each rule is IF → THEN, with an optional ELSE fallback.'),
            'add_rule' => FormsLang::get('rules.add_rule', 'Add rule'),
            'active' => FormsLang::get('rules.enabled', 'Active'),
            'name_placeholder' => FormsLang::get('rules.name', 'Name'),
            'rename' => FormsLang::get('rules.rename', 'Rename'),
            'if_when' => FormsLang::get('rules.if_when', 'When the following conditions match:'),
            'then_when' => FormsLang::get('rules.then_when', 'Execute these actions:'),
            'else_when' => FormsLang::get('rules.else_when', 'When conditions do NOT match (fallback):'),
            'logic_all' => FormsLang::get('rules.logic_all', 'ALL (AND)'),
            'logic_any' => FormsLang::get('rules.logic_any', 'ANY (OR)'),
            'add_condition' => FormsLang::get('rules.add_condition', '+ Add condition'),
            'add_else' => FormsLang::get('rules.add_else', '+ Add ELSE fallback'),
            'remove_else' => FormsLang::get('rules.remove_else', 'Remove ELSE'),
            'action' => FormsLang::get('rules.action_type', 'Action'),
            'message' => FormsLang::get('fields.check_message', 'Message'),
            'message_placeholder' => FormsLang::get(
                'rules.action_message_help',
                'Shown to the user when this branch fires.',
            ),
            'block' => FormsLang::get('gates.on_fail_block', 'Block — cannot continue'),
            'warn' => FormsLang::get('gates.on_fail_warn', 'Warn — show message, allow continue'),
            'trigger_workflow' => FormsLang::get(
                'rules.action_trigger_workflow',
                'Trigger Voodflow workflow',
            ),
            'workflow' => FormsLang::get('rules.workflow', 'Workflow'),
            'workflow_help' => FormsLang::get(
                'rules.workflow_help',
                'Runs when this branch fires. Only active workflows are listed.',
            ),
            'workflow_none' => FormsLang::get('rules.workflow_none', '— Select a workflow —'),
            'field' => FormsLang::get('rules.condition_field', 'Field'),
            'operator' => FormsLang::get('fields.check_operator', 'Operator'),
            'value' => FormsLang::get('rules.condition_value', 'Value'),
            'value_days' => FormsLang::get('rules.value_days', 'Days (N)'),
            'op_group_compare' => FormsLang::get('rules.op_group_compare', 'Compare'),
            'op_group_text' => FormsLang::get('rules.op_group_text', 'Text'),
            'op_group_empty' => FormsLang::get('rules.op_group_empty', 'Empty / boolean'),
            'op_group_list' => FormsLang::get('rules.op_group_list', 'Lists'),
            'op_group_dates' => FormsLang::get('rules.op_group_dates', 'Dates / expiry'),
            'settings' => FormsLang::get('rules.section_advanced', 'Execution settings & form step'),
            'evaluate_on' => FormsLang::get('rules.evaluate_on', 'Evaluation trigger'),
            'on_change' => FormsLang::get('rules.when_on_change', 'On input'),
            'on_submit' => FormsLang::get('rules.when_on_submit', 'On submit'),
            'on_step' => FormsLang::get('rules.when_on_step', 'On step advance'),
            'step' => FormsLang::get('rules.step', 'Form step'),
            'step_placeholder' => FormsLang::get('rules.step_placeholder', 'Optional step id'),
            'preview' => FormsLang::get('rules.sidebar_title', 'Live Preview & Test'),
            'summary' => FormsLang::get('rules.live_summary', 'Live summary'),
            'used_fields' => FormsLang::get('rules.used_fields', 'Used fields'),
            'preview_help' => FormsLang::get('rules.preview_help', 'Change values to simulate IF. Result updates immediately.'),
            'ok' => FormsLang::get('rules.preview_ok', 'Would allow continue'),
            'blocked' => FormsLang::get('rules.preview_blocked', 'Would block'),
            'warned' => FormsLang::get('rules.preview_warned', 'Would warn'),
            'matched' => FormsLang::get('rules.preview_matched', 'MATCHED'),
            'not_matched' => FormsLang::get('rules.preview_not_matched', 'NOT MATCHED'),
            'triggered' => FormsLang::get('rules.preview_triggered', 'Rule Triggered: Actions Applied'),
            'not_triggered' => FormsLang::get('rules.preview_not_triggered', 'Rule not triggered'),
            'else_triggered' => FormsLang::get('rules.preview_else_triggered', 'ELSE applied'),
            'then_fired' => FormsLang::get('rules.preview_then_fired', 'THEN applied'),
            'else_fired' => FormsLang::get('rules.preview_else_fired', 'ELSE applied'),
            'checklist' => FormsLang::get('rules.preview_checklist', 'Condition checklist'),
            'actual' => FormsLang::get('rules.preview_actual', 'value'),
            'date' => FormsLang::get('rules.preview_date', 'date'),
            'chk_within_days' => FormsLang::get('rules.chk_within_days', ':field expires within :n days'),
            'chk_within_weeks' => FormsLang::get('rules.chk_within_weeks', ':field expires within :n weeks'),
            'chk_within_months' => FormsLang::get('rules.chk_within_months', ':field expires within :n months'),
            'chk_not_within_days' => FormsLang::get('rules.chk_not_within_days', ':field does not expire within :n days'),
            'chk_not_within_weeks' => FormsLang::get('rules.chk_not_within_weeks', ':field does not expire within :n weeks'),
            'chk_not_within_months' => FormsLang::get('rules.chk_not_within_months', ':field does not expire within :n months'),
            'chk_date_before' => FormsLang::get('rules.chk_date_before', ':field is before :n'),
            'chk_date_after' => FormsLang::get('rules.chk_date_after', ':field is after :n'),
            'chk_date_on_or_before' => FormsLang::get('rules.chk_date_on_or_before', ':field is on or before :n'),
            'chk_date_on_or_after' => FormsLang::get('rules.chk_date_on_or_after', ':field is on or after :n'),
            'rendered_effect' => FormsLang::get('rules.preview_rendered_effect', 'Rendered form effect'),
            'effect_block' => FormsLang::get('rules.preview_effect_block', 'Block submit'),
            'effect_warn' => FormsLang::get('rules.preview_effect_warn', 'Warning'),
            'empty' => FormsLang::get('rules.preview_empty', 'Add IF conditions to preview this rule.'),
            'delete_rule' => FormsLang::get('rules.delete_rule', 'Delete'),
            'delete_rule_heading' => FormsLang::get('rules.delete_rule_heading', 'Delete rule'),
            'delete_rule_confirm' => FormsLang::get(
                'rules.delete_rule_confirm',
                'Delete this rule? This takes effect immediately in the editor; save the form to persist.',
            ),
            'delete_rule_cancel' => FormsLang::get('rules.delete_rule_cancel', 'Cancel'),
            'duplicate_rule' => FormsLang::get('rules.duplicate_rule', 'Duplicate'),
            'select_rule' => FormsLang::get('rules.select_rule', 'Select rule'),
            'no_rules' => FormsLang::get('rules.no_rules', 'No rules yet. Add one to get started.'),
            'step_any' => FormsLang::get('rules.step_any', 'All steps'),
            'new_rule' => FormsLang::get('rules.new_rule_name', 'New rule'),
        ];
    }

    /**
     * @return list<array{label: string, options: list<array{value: string, label: string}>}>
     */
    private static function operatorGroups(): array
    {
        $label = static fn (string $key, string $fallback): string => FormsLang::get('operators.' . $key, $fallback);

        $groups = [
            'op_group_compare' => [
                'eq' => '=',
                'neq' => '!=',
                'gt' => '>',
                'gte' => '>=',
                'lt' => '<',
                'lte' => '<=',
            ],
            'op_group_text' => [
                'contains' => 'contains',
                'not_contains' => 'not contains',
                'starts_with' => 'starts with',
                'ends_with' => 'ends with',
            ],
            'op_group_empty' => [
                'is_true' => 'is true',
                'is_false' => 'is false',
                'is_null' => 'is null',
                'is_not_null' => 'is not null',
                'is_empty' => 'empty',
                'is_not_empty' => 'not empty',
            ],
            'op_group_dates' => [
                'within_days' => 'expires within N days',
                'within_weeks' => 'expires within N weeks',
                'within_months' => 'expires within N months',
                'not_within_days' => 'does not expire within N days',
                'not_within_weeks' => 'does not expire within N weeks',
                'not_within_months' => 'does not expire within N months',
                'date_before' => 'date before',
                'date_after' => 'date after',
                'date_on_or_before' => 'date on or before',
                'date_on_or_after' => 'date on or after',
            ],
            'op_group_list' => [
                'in' => 'in list',
                'not_in' => 'not in list',
                'gte_all' => '≥ every value in list',
                'lte_all' => '≤ every value in list',
                'gt_all' => '> every value in list',
                'lt_all' => '< every value in list',
                'eq_all' => '= every value in list',
                'not_gte_all' => 'fails ≥ on at least one list value',
            ],
        ];

        $out = [];
        foreach ($groups as $groupKey => $ops) {
            $options = [];
            foreach ($ops as $value => $fallback) {
                $options[] = [
                    'value' => $value,
                    'label' => $label($value, $fallback),
                ];
            }
            $out[] = [
                'label' => FormsLang::get('rules.' . $groupKey, $groupKey),
                'options' => $options,
            ];
        }

        return $out;
    }

    /**
     * @param  list<array{label: string, options: list<array{value: string, label: string}>}>  $groups
     * @return list<array{value: string, label: string}>
     */
    private static function flatOperatorOptions(array $groups): array
    {
        $out = [];
        foreach ($groups as $group) {
            foreach ($group['options'] as $opt) {
                $out[] = $opt;
            }
        }

        return $out;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function stepOptions(Get $get): array
    {
        $steps = $get('schema.steps');
        if (! is_array($steps)) {
            $steps = $get('/data.schema.steps');
        }
        if (! is_array($steps)) {
            return [];
        }

        $out = [];
        $index = 0;
        foreach ($steps as $step) {
            if (! is_array($step)) {
                continue;
            }
            $id = trim((string) ($step['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            $index++;
            $label = trim((string) ($step['label'] ?? ''));
            $out[] = [
                'value' => $id,
                'label' => $label !== '' ? $index . '. ' . $label : $index . '. ' . $id,
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $map
     * @return list<array{value: string, label: string}>
     */
    private static function optionsList(array $map): array
    {
        $out = [];
        foreach ($map as $value => $label) {
            $out[] = [
                'value' => (string) $value,
                'label' => (string) $label,
            ];
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @return array<string, string>
     */
    private static function fieldLabels(array $fields): array
    {
        try {
            /** @var DataSourceManager $manager */
            $manager = app(DataSourceManager::class);
            $out = CheckTokenSuggestions::labeledForSchemaFields(
                $fields,
                static fn (string $sourceKey): array => $manager->suggestMetaKeysForSource($sourceKey),
            );
        } catch (\Throwable) {
            $out = CheckTokenSuggestions::labeledForSchemaFields($fields);
        }

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }
            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $label = trim((string) ($field['label'] ?? ''));
            $title = $label !== '' ? $label : $name;
            $out[$name] = $title;
            $out['{{fields.' . $name . '}}'] ??= $title;
        }

        return $out;
    }

    private static function formLocale(mixed $livewire): ?string
    {
        if (! is_object($livewire)) {
            return null;
        }

        if (isset($livewire->data) && is_array($livewire->data) && filled($livewire->data['locale'] ?? null)) {
            return (string) $livewire->data['locale'];
        }

        if (isset($livewire->record) && is_object($livewire->record) && isset($livewire->record->locale)) {
            return (string) $livewire->record->locale;
        }

        return null;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function customActionOptions(): array
    {
        if (! function_exists('app') || ! app()->bound(RuleActionRegistry::class)) {
            return [];
        }

        $out = [];
        foreach (app(RuleActionRegistry::class)->customOptions() as $value => $label) {
            $out[] = [
                'value' => (string) $value,
                'label' => (string) $label,
            ];
        }

        return $out;
    }
}
