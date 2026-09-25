<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Best-effort conversion of simple ReactFlow graphs → schema.rules AST.
 *
 * Supported MVP pattern:
 *   [Trigger?] → If (conditions) --false→ Outcome(block|warn, message)
 *
 * Note: canvas FALSE handle historically meant “check failed”. With AST
 * semantics (IF match → THEN act), If conditions are stored as fire-when
 * conditions (same rows the user edits on the If node).
 */
final class ChecksFlowSync
{
    public const RULE_ID_PREFIX = 'flow_';

    /**
     * @param  array<string, mixed>  $canvas
     * @return array{rules: list<array<string, mixed>>, note: string, synced: bool}
     */
    public static function exportSimpleRules(array $canvas): array
    {
        $canvas = ChecksFlowCanvas::normalize($canvas);
        $nodes = [];
        foreach ($canvas['nodes'] as $node) {
            if (is_array($node) && isset($node['id'])) {
                $nodes[(string) $node['id']] = $node;
            }
        }

        $edges = is_array($canvas['edges'] ?? null) ? $canvas['edges'] : [];
        $rules = [];

        foreach ($nodes as $nodeId => $node) {
            if (($node['type'] ?? '') !== 'if') {
                continue;
            }

            $data = is_array($node['data'] ?? null) ? $node['data'] : [];
            $conditions = is_array($data['conditions'] ?? null) ? $data['conditions'] : [];
            $conditionRows = [];

            foreach ($conditions as $condition) {
                if (! is_array($condition)) {
                    continue;
                }
                $field = FormRuleAst::normalizeToken((string) ($condition['column'] ?? $condition['field'] ?? $condition['left'] ?? ''));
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
                $conditionRows[] = $row;
            }

            if ($conditionRows === []) {
                continue;
            }

            $outcomeEdge = self::findEdge($edges, (string) $nodeId, 'false');
            if ($outcomeEdge === null) {
                continue;
            }

            $outcomeId = (string) ($outcomeEdge['target'] ?? '');
            $outcome = $nodes[$outcomeId] ?? null;
            if (! is_array($outcome) || ($outcome['type'] ?? '') !== 'outcome') {
                continue;
            }

            $outcomeData = is_array($outcome['data'] ?? null) ? $outcome['data'] : [];
            $onFail = strtolower((string) ($outcomeData['on_fail'] ?? 'block')) === 'warn' ? 'warn' : 'block';
            $message = trim((string) ($outcomeData['message'] ?? ''));

            $trigger = self::resolveTrigger($nodes, $edges, (string) $nodeId);
            $logic = self::inferLogic($conditions);

            $sourceId = trim((string) ($data['source_check_id'] ?? $data['source_rule_id'] ?? ''));
            $ruleId = $sourceId !== ''
                ? $sourceId
                : self::RULE_ID_PREFIX . preg_replace('/[^a-zA-Z0-9_]+/', '_', (string) $nodeId);

            $evaluateOn = $trigger['when'] === 'on_submit'
                ? ['on_submit']
                : ['on_change', 'on_submit'];

            $actions = [['type' => $onFail]];
            if ($message !== '') {
                $actions[] = ['type' => 'show_message', 'message' => $message];
            } else {
                $actions[] = [
                    'type' => 'show_message',
                    'message' => FormsLang::get('checks_flow.default_block_message', 'This check failed.'),
                ];
            }

            $rules[] = FormRuleAst::normalizeRule([
                'id' => $ruleId,
                'name' => (string) ($data['label'] ?? 'If rule'),
                'conditions' => [
                    'operator' => $logic,
                    'rules' => $conditionRows,
                ],
                'actions' => $actions,
                'evaluate_on' => $evaluateOn,
                '_from_checks_flow' => true,
            ]);
        }

        $rules = array_values(array_filter($rules));

        if ($rules === []) {
            return [
                'rules' => [],
                'synced' => false,
                'note' => FormsLang::get(
                    'checks_flow.sync_none',
                    'Canvas saved. No simple If→Block patterns to sync.',
                ),
            ];
        }

        return [
            'rules' => $rules,
            'synced' => true,
            'note' => FormsLang::get(
                'checks_flow.sync_ok',
                'Synced :count simple If→outcome pattern(s) into schema.rules.',
                ['count' => (string) count($rules)],
            ),
        ];
    }

    /**
     * @deprecated
     *
     * @param  array<string, mixed>  $canvas
     * @return array{checks: list<array<string, mixed>>, note: string, synced: bool}
     */
    public static function exportSimpleChecks(array $canvas): array
    {
        $result = self::exportSimpleRules($canvas);

        return [
            'checks' => $result['rules'],
            'note' => $result['note'],
            'synced' => $result['synced'],
        ];
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $canvas
     * @return array<string, mixed>
     */
    public static function mergeIntoSchema(array $schema, array $canvas): array
    {
        $result = self::exportSimpleRules($canvas);
        $existing = FormRuleAst::fromSchema($schema);

        $replacedIds = [];
        foreach ($result['rules'] as $rule) {
            if (! is_array($rule)) {
                continue;
            }
            $id = (string) ($rule['id'] ?? '');
            if ($id !== '') {
                $replacedIds[$id] = true;
            }
            if (str_starts_with($id, self::RULE_ID_PREFIX)) {
                $replacedIds[$id] = true;
            }
        }

        $kept = array_values(array_filter(
            $existing,
            static function (mixed $rule) use ($replacedIds): bool {
                if (! is_array($rule)) {
                    return false;
                }
                $id = (string) ($rule['id'] ?? '');
                if (isset($replacedIds[$id])) {
                    return false;
                }
                if (str_starts_with($id, self::RULE_ID_PREFIX)) {
                    return false;
                }

                return ! (($rule['_from_checks_flow'] ?? false) === true);
            },
        ));

        foreach ($result['rules'] as $rule) {
            if (! is_array($rule)) {
                continue;
            }
            unset($rule['_from_checks_flow']);
            $kept[] = $rule;
        }

        $schema = FormRuleAst::putIntoSchema($schema, $kept);

        $canvas = ChecksFlowCanvas::normalize($canvas);
        $canvas['synced_at'] = gmdate('c');
        $canvas['sync_note'] = $result['note'];

        return ChecksFlowCanvas::putIntoSchema($schema, $canvas);
    }

    /**
     * @param  list<mixed>  $conditions
     */
    private static function inferLogic(array $conditions): string
    {
        foreach ($conditions as $i => $condition) {
            if ($i === 0 || ! is_array($condition)) {
                continue;
            }
            $logic = strtoupper((string) ($condition['logic'] ?? 'AND'));
            if ($logic === 'OR') {
                return 'or';
            }
        }

        return 'and';
    }

    /**
     * @param  list<array<string, mixed>>  $edges
     */
    private static function findEdge(array $edges, string $sourceId, string $sourceHandle): ?array
    {
        foreach ($edges as $edge) {
            if (! is_array($edge)) {
                continue;
            }
            if ((string) ($edge['source'] ?? '') !== $sourceId) {
                continue;
            }
            if ((string) ($edge['sourceHandle'] ?? '') !== $sourceHandle) {
                continue;
            }

            return $edge;
        }

        return null;
    }

    /**
     * @param  array<string, array<string, mixed>>  $nodes
     * @param  list<array<string, mixed>>  $edges
     * @return array{when: string, trigger_fields: list<string>}
     */
    private static function resolveTrigger(array $nodes, array $edges, string $ifNodeId): array
    {
        $when = 'on_change';
        $triggerFields = [];

        foreach ($edges as $edge) {
            if (! is_array($edge)) {
                continue;
            }
            if ((string) ($edge['target'] ?? '') !== $ifNodeId) {
                continue;
            }

            $sourceId = (string) ($edge['source'] ?? '');
            $source = $nodes[$sourceId] ?? null;
            if (! is_array($source)) {
                continue;
            }

            $type = (string) ($source['type'] ?? '');
            if ($type === 'trigger') {
                $data = is_array($source['data'] ?? null) ? $source['data'] : [];
                $whenRaw = (string) ($data['when'] ?? 'on_change');
                $when = $whenRaw === 'on_submit' ? 'on_submit' : 'on_change';
                $fields = $data['trigger_fields'] ?? [];
                if (is_array($fields)) {
                    $triggerFields = array_values(array_filter(array_map(
                        static fn (mixed $f): string => trim((string) $f),
                        $fields,
                    ), static fn (string $f): bool => $f !== ''));
                }
            }
        }

        return [
            'when' => $when,
            'trigger_fields' => array_values(array_unique($triggerFields)),
        ];
    }
}
