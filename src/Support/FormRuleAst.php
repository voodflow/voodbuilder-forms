<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Support\Rules\RuleActionRegistry;

/**
 * Form rules AST — single source of truth for gates (replaces schema.checks).
 *
 * Semantics: IF conditions match → THEN actions; optional ELSE when they do not.
 * Dependencies (trigger fields) and evaluate_on defaults are derived, not edited.
 *
 * @phpstan-type Condition array{field: string, operator: string, value?: mixed}
 * @phpstan-type ConditionGroup array{operator: string, rules: list<Condition>}
 * @phpstan-type Action array{type: string, message?: string}
 * @phpstan-type Rule array{
 *     id: string,
 *     name: string,
 *     enabled?: bool,
 *     conditions: ConditionGroup,
 *     actions: list<Action>,
 *     else_actions?: list<Action>,
 *     evaluate_on?: list<string>,
 *     step?: string|null
 * }
 */
final class FormRuleAst
{
    public const SCHEMA_KEY = 'rules';

    private static function actionRegistry(): ?RuleActionRegistry
    {
        if (! function_exists('app') || ! app()->bound(RuleActionRegistry::class)) {
            return null;
        }

        return app(RuleActionRegistry::class);
    }

    /**
     * @return array{
     *     id: string,
     *     name: string,
     *     enabled: bool,
     *     conditions: array{operator: string, rules: list<array<string, mixed>>},
     *     actions: list<array<string, mixed>>,
     *     else_actions: list<array<string, mixed>>,
     *     evaluate_on: list<string>,
     *     step: string|null
     * }
     */
    public static function emptyRule(string $id = 'rule'): array
    {
        return [
            'id' => $id,
            'name' => $id,
            'enabled' => true,
            'conditions' => [
                'operator' => 'and',
                'rules' => [],
            ],
            'actions' => [
                ['type' => 'block', 'message' => ''],
            ],
            'else_actions' => [],
            'evaluate_on' => ['on_change', 'on_submit'],
            'step' => null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function normalizeList(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach (array_values($raw) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $normalized = self::normalizeRule($row);
            if ($normalized !== null) {
                $out[] = $normalized;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $rule
     * @return array<string, mixed>|null
     */
    public static function normalizeRule(array $rule): ?array
    {
        $id = trim((string) ($rule['id'] ?? ''));
        if ($id === '') {
            $id = 'rule_' . substr(sha1(json_encode($rule) ?: uniqid('', true)), 0, 10);
        }

        $conditions = is_array($rule['conditions'] ?? null) ? $rule['conditions'] : [];
        $conditionRules = is_array($conditions['rules'] ?? null) ? array_values($conditions['rules']) : [];
        $normalizedConditions = [];

        foreach ($conditionRules as $condition) {
            if (! is_array($condition)) {
                continue;
            }
            $field = self::normalizeToken((string) ($condition['field'] ?? $condition['left'] ?? ''));
            if ($field === '') {
                continue;
            }
            $operator = Comparison::normalizeOperator($condition['operator'] ?? 'eq');
            $row = [
                'field' => $field,
                'operator' => $operator,
            ];
            if (Comparison::requiresRightOperand($operator)) {
                $row['value'] = $condition['value'] ?? $condition['right'] ?? null;
            }
            $normalizedConditions[] = $row;
        }

        $actions = self::normalizeActions(
            is_array($rule['actions'] ?? null) ? $rule['actions'] : [],
            $rule,
        );

        $elseActions = self::normalizeElseActions(
            is_array($rule['else_actions'] ?? null) ? $rule['else_actions'] : [],
        );

        $evaluateOn = self::normalizeEvaluateOn($rule['evaluate_on'] ?? null, $actions);

        return [
            'id' => $id,
            'name' => trim((string) ($rule['name'] ?? $rule['label'] ?? $id)) ?: $id,
            'enabled' => (bool) ($rule['enabled'] ?? true),
            'conditions' => [
                'operator' => strtolower((string) ($conditions['operator'] ?? $rule['logic'] ?? 'and')) === 'or' ? 'or' : 'and',
                'rules' => $normalizedConditions,
            ],
            'actions' => $actions,
            'else_actions' => $elseActions,
            'evaluate_on' => $evaluateOn,
            'step' => filled($rule['step'] ?? null) ? (string) $rule['step'] : null,
        ];
    }

    /**
     * Field names that should re-run this rule on change (inferred).
     *
     * @param  array<string, mixed>  $rule
     * @return list<string>
     */
    public static function inferTriggerFields(array $rule): array
    {
        $fields = [];
        $conditions = is_array($rule['conditions']['rules'] ?? null) ? $rule['conditions']['rules'] : [];

        foreach ($conditions as $condition) {
            if (! is_array($condition)) {
                continue;
            }
            foreach (['field', 'value'] as $key) {
                $raw = $condition[$key] ?? null;
                if (! is_string($raw) && ! is_numeric($raw)) {
                    continue;
                }
                $name = self::fieldNameFromToken((string) $raw);
                if ($name !== '') {
                    $fields[] = $name;
                }
            }
        }

        return array_values(array_unique($fields));
    }

    public static function fieldNameFromToken(string $token): string
    {
        $token = trim($token);
        if ($token === '') {
            return '';
        }

        // Literals (numbers, booleans) are not field dependencies
        if (preg_match('/^-?\d+(\.\d+)?$/', $token) === 1) {
            return '';
        }
        if (in_array(strtolower($token), ['true', 'false', 'null'], true)) {
            return '';
        }

        if (preg_match('/^\{\{(?:fields|resolved|payload)\.([^.}]+)(?:\.|})/', $token, $m) === 1) {
            return $m[1];
        }

        if (! str_contains($token, '{{') && ! str_contains($token, '.')) {
            // Bare field name only when it looks like an identifier
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $token) === 1) {
                return $token;
            }

            return '';
        }

        if (preg_match('/^(?:fields|resolved|payload)\.([^.]+)/', $token, $m) === 1) {
            return $m[1];
        }

        return '';
    }

    /**
     * Human label for a condition operand (keeps meta, e.g. "Matricola · Training Level").
     *
     * @param  array<string, string>  $fieldLabels  token/field → label
     * @param  list<array<string, mixed>>  $schemaFields
     */
    public static function operandLabel(string $token, array $fieldLabels = [], array $schemaFields = []): string
    {
        $token = trim($token);
        if ($token === '') {
            return '';
        }

        if (isset($fieldLabels[$token]) && $fieldLabels[$token] !== '') {
            return $fieldLabels[$token];
        }

        if ($schemaFields !== []) {
            $fromSuggestions = CheckTokenSuggestions::labelForToken($token, $schemaFields);
            if ($fromSuggestions !== '' && $fromSuggestions !== $token) {
                return $fromSuggestions;
            }
        }

        if (preg_match('/^\{\{\s*resolved\.([A-Za-z_][A-Za-z0-9_]*)\.meta\.([A-Za-z_][A-Za-z0-9_]*)\s*\}\}$/', $token, $m) === 1
            || preg_match('/(?:^|\.)([A-Za-z_][A-Za-z0-9_]*)\.meta\.([A-Za-z_][A-Za-z0-9_]*)(?:}})?$/', $token, $m) === 1) {
            $bare = $m[1];
            $meta = $m[2];
            $fieldTitle = $fieldLabels[$bare]
                ?? $fieldLabels['{{fields.' . $bare . '}}']
                ?? $bare;

            return $fieldTitle . ' · ' . CheckTokenSuggestions::metaLabel($meta);
        }

        $bare = self::fieldNameFromToken($token);

        return $fieldLabels[$bare]
            ?? ($bare !== '' ? $bare : $token);
    }

    /**
     * Plain-language summary (locale-aware via FormsLang, English fallback).
     *
     * @param  array<string, mixed>  $rule
     * @param  array<string, string>  $fieldLabels  token/field → label
     * @param  list<array<string, mixed>>  $schemaFields
     */
    public static function liveSummary(array $rule, array $fieldLabels = [], array $schemaFields = []): string
    {
        $rule = self::normalizeRule($rule) ?? self::emptyRule();
        $conditions = $rule['conditions']['rules'];
        $join = ($rule['conditions']['operator'] ?? 'and') === 'or'
            ? FormsLang::get('rules.summary_or', 'or')
            : FormsLang::get('rules.summary_and', 'and');

        $parts = [];
        foreach ($conditions as $condition) {
            $fieldKey = (string) ($condition['field'] ?? '');
            $label = self::operandLabel($fieldKey, $fieldLabels, $schemaFields);
            $op = Comparison::normalizeOperator($condition['operator'] ?? 'eq');
            $opLabel = FormsLang::get('operators.' . $op, $op);
            if (Comparison::requiresRightOperand($op)) {
                $value = $condition['value'] ?? '';
                $valueLabel = is_scalar($value)
                    ? self::operandLabel((string) $value, $fieldLabels, $schemaFields)
                    : '';
                // Numeric / bare literals keep their string form when operandLabel finds no field.
                if ($valueLabel === '' && is_scalar($value)) {
                    $valueLabel = (string) $value;
                }
                $parts[] = trim($label . ' ' . $opLabel . ' ' . $valueLabel);
            } else {
                $parts[] = trim($label . ' ' . $opLabel);
            }
        }

        $ifPart = $parts === []
            ? FormsLang::get('rules.summary_no_conditions', 'no conditions')
            : implode(' ' . $join . ' ', $parts);

        $severity = self::actionSeverity($rule);
        $thenPart = $severity === 'warn'
            ? FormsLang::get('rules.action_warn', 'warn')
            : FormsLang::get('rules.action_block', 'block submit');

        $summary = FormsLang::get(
            'rules.summary_template',
            'If :if, then :then.',
            ['if' => $ifPart, 'then' => $thenPart],
        );

        if (self::hasElse($rule)) {
            $elseSeverity = self::elseActionSeverity($rule);
            $elsePart = $elseSeverity === 'warn'
                ? FormsLang::get('rules.action_warn', 'warn')
                : FormsLang::get('rules.action_block', 'block submit');
            $summary .= ' ' . FormsLang::get(
                'rules.summary_else_template',
                'Else :else.',
                ['else' => $elsePart],
            );
        }

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public static function hasElse(array $rule): bool
    {
        $else = $rule['else_actions'] ?? null;

        return is_array($else) && $else !== [];
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public static function actionSeverity(array $rule): string
    {
        return self::severityFromActions($rule['actions'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public static function elseActionSeverity(array $rule): string
    {
        return self::severityFromActions($rule['else_actions'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public static function actionMessage(array $rule): string
    {
        return self::messageFromActions($rule['actions'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public static function elseActionMessage(array $rule): string
    {
        return self::messageFromActions($rule['else_actions'] ?? []);
    }

    private static function severityFromActions(mixed $actions): string
    {
        if (! is_array($actions)) {
            return 'block';
        }

        $registry = self::actionRegistry();
        $sawPass = false;
        foreach ($actions as $action) {
            if (! is_array($action)) {
                continue;
            }
            $type = (string) ($action['type'] ?? '');
            if ($type === 'warn') {
                return 'warn';
            }
            if ($type === 'block') {
                return 'block';
            }
            if ($type === 'trigger_workflow') {
                $sawPass = true;
            }
            if ($registry?->isCustom($type)) {
                $customSeverity = $registry->severity($type);
                if ($customSeverity === 'block') {
                    return 'block';
                }
                if ($customSeverity === 'warn') {
                    return 'warn';
                }
                if ($customSeverity === 'pass') {
                    $sawPass = true;
                }
            }
        }

        return $sawPass ? 'pass' : 'block';
    }

    private static function messageFromActions(mixed $actions): string
    {
        if (! is_array($actions)) {
            return '';
        }
        foreach ($actions as $action) {
            if (! is_array($action)) {
                continue;
            }
            $message = trim((string) ($action['message'] ?? ''));
            if ($message !== '') {
                return $message;
            }
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public static function primaryActionType(array $rule, string $branch = 'then'): string
    {
        $actions = $branch === 'else'
            ? ($rule['else_actions'] ?? [])
            : ($rule['actions'] ?? []);
        if (! is_array($actions) || $actions === []) {
            return 'block';
        }
        $first = $actions[0] ?? null;
        if (! is_array($first)) {
            return 'block';
        }
        $type = strtolower((string) ($first['type'] ?? 'block'));

        return in_array($type, ['block', 'warn', 'trigger_workflow'], true) ? $type : 'block';
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public static function workflowIdFromRule(array $rule, string $branch = 'then'): string
    {
        $actions = $branch === 'else'
            ? ($rule['else_actions'] ?? [])
            : ($rule['actions'] ?? []);
        if (! is_array($actions)) {
            return '';
        }
        foreach ($actions as $action) {
            if (! is_array($action)) {
                continue;
            }
            if (strtolower((string) ($action['type'] ?? '')) !== 'trigger_workflow') {
                continue;
            }
            $id = trim((string) ($action['workflow_id'] ?? ''));
            if ($id !== '') {
                return $id;
            }
        }

        return '';
    }

    /**
     * Normalize THEN actions: one outcome (block|warn|trigger_workflow) plus optional fields.
     *
     * Legacy multi-row (block/warn + show_message) collapses into a single severity row.
     * trigger_workflow keeps workflow_id; may stand alone (non-blocking) or follow block/warn.
     * Custom actions registered via {@see RuleActionRegistry} are preserved after built-ins.
     *
     * @param  list<mixed>  $rawActions
     * @param  array<string, mixed>  $rule
     * @return list<array<string, mixed>>
     */
    public static function normalizeActions(array $rawActions, array $rule = []): array
    {
        $severity = null;
        $message = '';
        $workflowId = '';
        $custom = [];
        $registry = self::actionRegistry();

        foreach ($rawActions as $action) {
            if (! is_array($action)) {
                continue;
            }
            $type = strtolower((string) ($action['type'] ?? ''));
            if ($type === 'warn') {
                $severity = 'warn';
            } elseif ($type === 'block' && $severity !== 'warn') {
                $severity = 'block';
            } elseif ($type === 'trigger_workflow') {
                $candidateId = trim((string) ($action['workflow_id'] ?? ''));
                if ($candidateId !== '') {
                    $workflowId = $candidateId;
                }
                if ($severity === null) {
                    $severity = 'pass';
                }
            } elseif ($registry?->isCustom($type)) {
                $row = ['type' => $type];
                foreach (['message', 'workflow_id', 'url', 'payload'] as $key) {
                    if (array_key_exists($key, $action)) {
                        $row[$key] = $action[$key];
                    }
                }
                $custom[] = $row;
            }

            if (in_array($type, ['show_message', 'block', 'warn', 'trigger_workflow'], true)) {
                $candidate = trim((string) ($action['message'] ?? ''));
                if ($candidate !== '') {
                    $message = $candidate;
                }
            }
        }

        if ($severity === null && $custom !== []) {
            $severity = 'pass';
        }

        if ($severity === null) {
            $severity = strtolower((string) ($rule['on_fail'] ?? 'block')) === 'warn' ? 'warn' : 'block';
            if ($message === '') {
                $message = trim((string) ($rule['message'] ?? ''));
            }
        }

        if ($severity === 'pass') {
            $out = [];
            if ($workflowId !== '') {
                $out[] = [
                    'type' => 'trigger_workflow',
                    'workflow_id' => $workflowId,
                    'message' => $message,
                ];
            } elseif ($message !== '') {
                $out[] = [
                    'type' => 'trigger_workflow',
                    'workflow_id' => '',
                    'message' => $message,
                ];
            }

            return array_values(array_merge($out, $custom));
        }

        $out = [[
            'type' => $severity,
            'message' => $message,
        ]];

        if ($workflowId !== '') {
            $out[] = [
                'type' => 'trigger_workflow',
                'workflow_id' => $workflowId,
            ];
        }

        return array_values(array_merge($out, $custom));
    }

    /**
     * Optional ELSE branch — empty list means no ELSE.
     *
     * @param  list<mixed>  $rawActions
     * @return list<array<string, mixed>>
     */
    public static function normalizeElseActions(array $rawActions): array
    {
        if ($rawActions === []) {
            return [];
        }

        return self::normalizeActions($rawActions, ['on_fail' => 'block']);
    }

    /**
     * Convert a legacy schema.checks[] row into an AST rule (fail-when semantics inverted).
     *
     * Legacy: PASS when rules match. AST: FIRE actions when conditions match.
     * For logic AND + on_fail block: invert each operator.
     * For logic OR (pass if any): fire when ALL inverted (De Morgan) — approximate with AND of negations.
     *
     * @param  array<string, mixed>  $check
     * @return array<string, mixed>
     */
    public static function fromLegacyCheck(array $check): array
    {
        $logic = strtolower((string) ($check['logic'] ?? 'and'));
        $legacyRules = is_array($check['rules'] ?? null) ? $check['rules'] : [];
        $conditions = [];

        foreach ($legacyRules as $legacy) {
            if (! is_array($legacy)) {
                continue;
            }
            $left = self::normalizeToken((string) ($legacy['left'] ?? ''));
            if ($left === '') {
                continue;
            }
            $op = Comparison::normalizeOperator($legacy['operator'] ?? 'eq');
            $inverted = self::invertOperator($op);
            $row = [
                'field' => $left,
                'operator' => $inverted,
            ];
            if (Comparison::requiresRightOperand($inverted)) {
                $row['value'] = $legacy['right'] ?? null;
            }
            $conditions[] = $row;
        }

        // De Morgan: NOT (A OR B) = (NOT A) AND (NOT B); NOT (A AND B) = (NOT A) OR (NOT B)
        $conditionOperator = $logic === 'or' ? 'and' : 'or';

        $onFail = strtolower((string) ($check['on_fail'] ?? 'block')) === 'warn' ? 'warn' : 'block';
        $message = (string) ($check['message'] ?? '');
        $when = (string) ($check['when'] ?? 'on_change');
        $evaluateOn = $when === 'on_submit' ? ['on_submit'] : ['on_change', 'on_submit'];

        return self::normalizeRule([
            'id' => (string) ($check['id'] ?? 'rule'),
            'name' => (string) ($check['label'] ?? $check['id'] ?? 'rule'),
            'conditions' => [
                'operator' => $conditionOperator,
                'rules' => $conditions,
            ],
            'actions' => [
                ['type' => $onFail, 'message' => $message],
            ],
            'evaluate_on' => $evaluateOn,
            'step' => $check['step'] ?? null,
        ]) ?? self::emptyRule();
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function putIntoSchema(array $schema, array $rules): array
    {
        $schema[self::SCHEMA_KEY] = self::normalizeList($rules);
        unset($schema['checks']);

        return $schema;
    }

    /**
     * @param  array<string, mixed>|null  $schema
     * @return list<array<string, mixed>>
     */
    public static function fromSchema(?array $schema): array
    {
        if (! is_array($schema)) {
            return [];
        }

        if (isset($schema[self::SCHEMA_KEY]) && is_array($schema[self::SCHEMA_KEY]) && $schema[self::SCHEMA_KEY] !== []) {
            return self::normalizeList($schema[self::SCHEMA_KEY]);
        }

        // Dev-only convenience: migrate in-memory if old checks still present
        if (isset($schema['checks']) && is_array($schema['checks']) && $schema['checks'] !== []) {
            return array_values(array_filter(array_map(
                static fn (mixed $check): ?array => is_array($check)
                    ? self::fromLegacyCheck($check)
                    : null,
                array_values($schema['checks']),
            )));
        }

        return self::normalizeList($schema[self::SCHEMA_KEY] ?? []);
    }

    public static function normalizeToken(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (str_starts_with($value, '{{') && str_ends_with($value, '}}')) {
            return $value;
        }

        if (str_starts_with($value, 'fields.') || str_starts_with($value, 'resolved.') || str_starts_with($value, 'payload.')) {
            return '{{' . $value . '}}';
        }

        if (! str_contains($value, '.') && ! str_contains($value, '{{')) {
            return '{{fields.' . $value . '}}';
        }

        return '{{' . $value . '}}';
    }

    private static function invertOperator(string $operator): string
    {
        return match ($operator) {
            'eq' => 'neq',
            'neq' => 'eq',
            'gt' => 'lte',
            'gte' => 'lt',
            'lt' => 'gte',
            'lte' => 'gt',
            'is_true' => 'is_false',
            'is_false' => 'is_true',
            'is_empty' => 'is_not_empty',
            'is_not_empty' => 'is_empty',
            'is_null' => 'is_not_null',
            'is_not_null' => 'is_null',
            'contains' => 'not_contains',
            'not_contains' => 'contains',
            'gte_all' => 'not_gte_all',
            'not_gte_all' => 'gte_all',
            'within_days' => 'not_within_days',
            'not_within_days' => 'within_days',
            'within_weeks' => 'not_within_weeks',
            'not_within_weeks' => 'within_weeks',
            'within_months' => 'not_within_months',
            'not_within_months' => 'within_months',
            default => $operator,
        };
    }

    /**
     * @param  list<array<string, mixed>>  $actions
     * @return list<string>
     */
    private static function normalizeEvaluateOn(mixed $raw, array $actions): array
    {
        if (is_string($raw) && $raw !== '') {
            $raw = [$raw];
        }

        if (is_array($raw) && $raw !== []) {
            $out = [];
            foreach ($raw as $when) {
                $when = (string) $when;
                if (in_array($when, ['on_change', 'on_submit', 'on_step'], true)) {
                    $out[] = $when;
                }
            }
            if ($out !== []) {
                return array_values(array_unique($out));
            }
        }

        // Default: reactive + submit (one rule, no submit_* duplicates)
        $severity = self::actionSeverity(['actions' => $actions]);

        return $severity === 'warn'
            ? ['on_change']
            : ['on_change', 'on_submit'];
    }
}
