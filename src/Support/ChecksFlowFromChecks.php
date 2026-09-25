<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Build a Checks Flow canvas from schema.rules AST (no Field nodes).
 *
 * Layout: one horizontal chain per rule — Trigger → If → FALSE → Outcome.
 */
final class ChecksFlowFromChecks
{
    public const COL_TRIGGER = 40;

    public const COL_IF = 320;

    public const COL_OUTCOME = 720;

    public const ROW_GAP = 240;

    /**
     * @param  array<string, mixed>  $schema
     * @return array{version: int, nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>, viewport: array<string, mixed>}
     */
    public static function build(array $schema): array
    {
        $rules = FormRuleAst::fromSchema($schema);
        $nodes = [];
        $edges = [];
        $row = 0;

        foreach ($rules as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $id = trim((string) ($rule['id'] ?? ''));
            if ($id === '') {
                continue;
            }

            $safe = preg_replace('/[^a-zA-Z0-9_]+/', '_', $id) ?: 'rule';
            $y = 40 + ($row * self::ROW_GAP);
            $trigId = 'trig_' . $safe;
            $ifId = 'if_' . $safe;
            $outId = 'out_' . $safe;

            $evaluateOn = is_array($rule['evaluate_on'] ?? null) ? $rule['evaluate_on'] : ['on_change'];
            $when = in_array('on_change', $evaluateOn, true) ? 'on_change' : 'on_submit';
            $triggerFields = FormRuleAst::inferTriggerFields($rule);

            $nodes[] = [
                'id' => $trigId,
                'type' => 'trigger',
                'position' => ['x' => self::COL_TRIGGER, 'y' => $y],
                'data' => [
                    'when' => $when,
                    'trigger_fields' => $triggerFields,
                    'label' => $when === 'on_change' ? 'On change' : 'On submit',
                ],
            ];

            $conditions = [];
            $join = (($rule['conditions']['operator'] ?? 'and') === 'or') ? 'OR' : 'AND';
            foreach (is_array($rule['conditions']['rules'] ?? null) ? $rule['conditions']['rules'] : [] as $i => $condition) {
                if (! is_array($condition)) {
                    continue;
                }
                $field = (string) ($condition['field'] ?? '');
                $column = $field;
                if (preg_match('/^\{\{fields\.([^}]+)\}\}$/', $field, $m) === 1) {
                    $column = $m[1];
                }
                $conditions[] = [
                    'column' => $column,
                    'operator' => Comparison::normalizeOperator($condition['operator'] ?? 'eq'),
                    'value' => $condition['value'] ?? '',
                    'logic' => $i === 0 ? 'AND' : $join,
                ];
            }

            $nodes[] = [
                'id' => $ifId,
                'type' => 'if',
                'position' => ['x' => self::COL_IF, 'y' => $y],
                'data' => [
                    'label' => (string) ($rule['name'] ?? $id),
                    'conditions' => $conditions,
                    'source_rule_id' => $id,
                    'source_check_id' => $id,
                ],
            ];

            $onFail = FormRuleAst::actionSeverity($rule);
            $nodes[] = [
                'id' => $outId,
                'type' => 'outcome',
                'position' => ['x' => self::COL_OUTCOME, 'y' => $y + 40],
                'data' => [
                    'on_fail' => $onFail,
                    'message' => FormRuleAst::actionMessage($rule),
                    'label' => $onFail === 'warn' ? 'Warn' : 'Block',
                ],
            ];

            $edges[] = [
                'id' => 'e_' . $safe . '_trig_if',
                'source' => $trigId,
                'target' => $ifId,
                'sourceHandle' => null,
                'targetHandle' => null,
            ];
            $edges[] = [
                'id' => 'e_' . $safe . '_if_out',
                'source' => $ifId,
                'target' => $outId,
                'sourceHandle' => 'false',
                'targetHandle' => null,
            ];

            $row++;
        }

        return [
            'version' => ChecksFlowCanvas::VERSION,
            'nodes' => $nodes,
            'edges' => $edges,
            'viewport' => ['x' => 0, 'y' => 0, 'zoom' => 0.75],
            'synced_at' => gmdate('c'),
            'sync_note' => FormsLang::get(
                'checks_flow.from_checks_note',
                'Canvas built from :count rule(s) — Trigger → If → Outcome (no field nodes).',
                ['count' => (string) $row],
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $canvas
     * @return array{version: int, nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>, viewport?: array<string, mixed>}
     */
    public static function withoutFieldNodes(array $canvas, bool $relayout = false): array
    {
        $canvas = ChecksFlowCanvas::normalize($canvas);
        $nodes = array_values(array_filter(
            $canvas['nodes'],
            static fn (mixed $n): bool => is_array($n) && ($n['type'] ?? '') !== 'field',
        ));
        $ids = [];
        foreach ($nodes as $node) {
            $ids[(string) $node['id']] = true;
        }

        $edges = array_values(array_filter(
            $canvas['edges'],
            static function (mixed $e) use ($ids): bool {
                if (! is_array($e)) {
                    return false;
                }

                return isset($ids[(string) ($e['source'] ?? '')], $ids[(string) ($e['target'] ?? '')]);
            },
        ));

        $canvas['nodes'] = $nodes;
        $canvas['edges'] = $edges;

        if ($relayout) {
            $canvas = self::relayoutChains($canvas);
        }

        return ChecksFlowCanvas::normalize($canvas);
    }

    /**
     * @param  array<string, mixed>  $canvas
     * @return array<string, mixed>
     */
    public static function relayoutChains(array $canvas): array
    {
        $canvas = ChecksFlowCanvas::normalize($canvas);
        $nodesById = [];
        foreach ($canvas['nodes'] as $node) {
            if (is_array($node) && isset($node['id'])) {
                $nodesById[(string) $node['id']] = $node;
            }
        }

        $ifNodes = array_values(array_filter(
            $nodesById,
            static fn (array $n): bool => ($n['type'] ?? '') === 'if',
        ));

        $placed = [];
        $row = 0;

        foreach ($ifNodes as $ifNode) {
            $ifId = (string) $ifNode['id'];
            $y = 40 + ($row * self::ROW_GAP);

            $triggerId = self::findUpstreamTrigger($canvas['edges'], $ifId, $nodesById);
            $outcomeId = self::findFalseOutcome($canvas['edges'], $ifId, $nodesById);

            if ($triggerId !== null && isset($nodesById[$triggerId])) {
                $nodesById[$triggerId]['position'] = ['x' => self::COL_TRIGGER, 'y' => $y];
                $placed[$triggerId] = true;
            }

            $nodesById[$ifId]['position'] = ['x' => self::COL_IF, 'y' => $y];
            $placed[$ifId] = true;

            if ($outcomeId !== null && isset($nodesById[$outcomeId])) {
                $nodesById[$outcomeId]['position'] = ['x' => self::COL_OUTCOME, 'y' => $y + 40];
                $placed[$outcomeId] = true;
            }

            $row++;
        }

        foreach ($nodesById as $id => $node) {
            if (isset($placed[$id])) {
                continue;
            }
            $nodesById[$id]['position'] = [
                'x' => self::COL_IF,
                'y' => 40 + ($row * self::ROW_GAP),
            ];
            $row++;
        }

        $canvas['nodes'] = array_values($nodesById);

        return $canvas;
    }

    /**
     * @param  list<array<string, mixed>>  $edges
     * @param  array<string, array<string, mixed>>  $nodesById
     */
    private static function findUpstreamTrigger(array $edges, string $ifId, array $nodesById): ?string
    {
        foreach ($edges as $edge) {
            if (! is_array($edge) || (string) ($edge['target'] ?? '') !== $ifId) {
                continue;
            }
            $source = (string) ($edge['source'] ?? '');
            if (($nodesById[$source]['type'] ?? '') === 'trigger') {
                return $source;
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $edges
     * @param  array<string, array<string, mixed>>  $nodesById
     */
    private static function findFalseOutcome(array $edges, string $ifId, array $nodesById): ?string
    {
        foreach ($edges as $edge) {
            if (! is_array($edge)) {
                continue;
            }
            if ((string) ($edge['source'] ?? '') !== $ifId) {
                continue;
            }
            if ((string) ($edge['sourceHandle'] ?? '') !== 'false') {
                continue;
            }
            $target = (string) ($edge['target'] ?? '');
            if (($nodesById[$target]['type'] ?? '') === 'outcome') {
                return $target;
            }
        }

        return null;
    }
}
