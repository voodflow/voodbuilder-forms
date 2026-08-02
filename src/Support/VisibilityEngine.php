<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

/**
 * Server-side conditional visibility for fields.
 *
 * Field shape (optional):
 *   visibility: {
 *     mode: "always" | "when" | "unless",
 *     logic: "and" | "or",
 *     rules: [{ field, operator, value }]
 *   }
 *
 * Client may hide fields for UX; submit validation still ignores hidden fields
 * and never trusts client visibility flags.
 */
final class VisibilityEngine
{
    /**
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     */
    public function isVisible(array $field, array $payload, array $resolved = []): bool
    {
        $visibility = is_array($field['visibility'] ?? null) ? $field['visibility'] : null;
        if ($visibility === null) {
            return true;
        }

        $mode = (string) ($visibility['mode'] ?? 'always');
        if ($mode === 'always' || $mode === '') {
            return true;
        }

        $rules = is_array($visibility['rules'] ?? null) ? $visibility['rules'] : [];
        if ($rules === []) {
            return true;
        }

        $logic = strtolower((string) ($visibility['logic'] ?? 'and')) === 'or' ? 'or' : 'and';
        $matched = $this->evaluateRules($rules, $logic, $payload, $resolved);

        return match ($mode) {
            'when' => $matched,
            'unless' => ! $matched,
            default => true,
        };
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @return list<array<string, mixed>>
     */
    public function visibleFields(array $fields, array $payload, array $resolved = []): array
    {
        $out = [];
        foreach ($fields as $field) {
            if (! is_array($field) || empty($field['name'])) {
                continue;
            }
            if ($this->isVisible($field, $payload, $resolved)) {
                $out[] = $field;
            }
        }

        return $out;
    }

    /**
     * @param  list<mixed>  $rules
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     */
    private function evaluateRules(array $rules, string $logic, array $payload, array $resolved): bool
    {
        $results = [];
        foreach ($rules as $rule) {
            if (! is_array($rule) || empty($rule['field'])) {
                continue;
            }
            $results[] = $this->evaluateRule($rule, $payload, $resolved);
        }

        if ($results === []) {
            return true;
        }

        return $logic === 'or'
            ? in_array(true, $results, true)
            : ! in_array(false, $results, true);
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     */
    private function evaluateRule(array $rule, array $payload, array $resolved): bool
    {
        $field = (string) $rule['field'];
        $operator = (string) ($rule['operator'] ?? 'eq');
        $expected = $rule['value'] ?? null;
        $actual = $payload[$field] ?? null;

        $context = [
            'payload' => $payload,
            'fields' => $payload,
            'resolved' => $resolved,
        ];
        $expected = TokenResolver::resolve($expected, $context);

        return Comparison::evaluate($actual, $operator, $expected);
    }
}
