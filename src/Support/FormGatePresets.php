<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Presets are shortcuts that *create* an AST rule, then disappear.
 * They do not remain as a parallel configuration layer.
 */
final class FormGatePresets
{
    public const FIELD_GATE_PREFIX = 'field_gate_';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            'must_be_true' => FormsLang::get(
                'gates.preset_must_be_true',
                'After verify, this value must be true',
            ),
            'must_be_gte' => FormsLang::get(
                'gates.preset_must_be_gte',
                'This number must be ≥ a threshold',
            ),
            'covers_all' => FormsLang::get(
                'gates.preset_covers_all',
                'This number must cover every selected item',
            ),
            'not_expiring_soon' => FormsLang::get(
                'gates.preset_not_expiring_soon',
                'Date must not fall within the next N days',
            ),
            'block_unless_checkbox' => FormsLang::get(
                'gates.preset_block_unless_checkbox',
                'Block unless checkbox is checked',
            ),
        ];
    }

    public static function requiresRight(string $preset): bool
    {
        return in_array($preset, ['must_be_gte', 'covers_all', 'not_expiring_soon'], true);
    }

    /**
     * Build a full AST rule from a preset (one-shot).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function buildRule(string $preset, array $input = []): array
    {
        $id = trim((string) ($input['id'] ?? '')) ?: 'rule_' . substr(sha1($preset . microtime()), 0, 8);
        $name = trim((string) ($input['name'] ?? $input['label'] ?? '')) ?: $id;
        $left = FormRuleAst::normalizeToken((string) ($input['left'] ?? $input['field'] ?? ''));
        $right = $input['right'] ?? $input['value'] ?? null;
        $bypass = trim((string) ($input['bypass_field'] ?? ''));
        $message = trim((string) ($input['message'] ?? ''));
        $severity = strtolower((string) ($input['on_fail'] ?? 'block')) === 'warn' ? 'warn' : 'block';

        $conditions = match ($preset) {
            'must_be_true' => [
                ['field' => $left, 'operator' => 'is_false'],
            ],
            'must_be_gte' => [
                [
                    'field' => $left,
                    'operator' => 'lt',
                    'value' => is_numeric($right) ? (int) $right : $right,
                ],
            ],
            'covers_all' => [
                [
                    'field' => $left,
                    'operator' => 'not_gte_all',
                    'value' => FormRuleAst::normalizeToken(is_scalar($right) ? (string) $right : ''),
                ],
            ],
            'not_expiring_soon' => [
                [
                    'field' => $left,
                    'operator' => 'within_days',
                    'value' => is_numeric($right) ? (int) $right : 30,
                ],
            ],
            'block_unless_checkbox' => [
                [
                    'field' => $left !== '' ? $left : FormRuleAst::normalizeToken($bypass),
                    'operator' => 'is_false',
                ],
            ],
            default => [
                ['field' => $left, 'operator' => 'is_false'],
            ],
        };

        if ($bypass !== '' && $preset !== 'block_unless_checkbox') {
            $conditions[] = [
                'field' => FormRuleAst::normalizeToken($bypass),
                'operator' => 'is_false',
            ];
        }

        $actions = [
            ['type' => $severity === 'warn' ? 'warn' : 'block'],
        ];
        if ($message !== '') {
            $actions[] = ['type' => 'show_message', 'message' => $message];
        }

        return FormRuleAst::normalizeRule([
            'id' => $id,
            'name' => $name,
            'conditions' => [
                'operator' => 'and',
                'rules' => $conditions,
            ],
            'actions' => $actions,
            'evaluate_on' => $severity === 'warn' ? ['on_change'] : ['on_change', 'on_submit'],
        ]) ?? FormRuleAst::emptyRule($id);
    }

    /**
     * Merge Builder field.gate configs into schema.rules (AST).
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function mergeFieldGatesIntoSchema(array $schema): array
    {
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : [];
        $existing = FormRuleAst::fromSchema($schema);

        $kept = array_values(array_filter(
            $existing,
            static function (mixed $rule): bool {
                if (! is_array($rule)) {
                    return false;
                }
                $id = (string) ($rule['id'] ?? '');

                return ! str_starts_with($id, self::FIELD_GATE_PREFIX);
            },
        ));

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $name = trim((string) ($field['name'] ?? ''));
            $gate = is_array($field['gate'] ?? null) ? $field['gate'] : null;
            if ($name === '' || $gate === null || ! (bool) ($gate['enabled'] ?? false)) {
                continue;
            }

            $left = trim((string) ($gate['left'] ?? ''));
            if ($left === '') {
                continue;
            }

            $kept[] = self::buildRule((string) ($gate['preset'] ?? 'must_be_true'), [
                'id' => self::FIELD_GATE_PREFIX . $name,
                'name' => (string) ($gate['label'] ?? ($field['label'] ?? $name)),
                'left' => $left,
                'right' => $gate['right'] ?? null,
                'bypass_field' => (string) ($gate['bypass_field'] ?? ''),
                'on_fail' => (string) ($gate['on_fail'] ?? 'block'),
                'message' => (string) ($gate['message'] ?? ''),
            ]);
        }

        return FormRuleAst::putIntoSchema($schema, $kept);
    }

    public static function normalizeToken(string $value): string
    {
        return FormRuleAst::normalizeToken($value);
    }
}
