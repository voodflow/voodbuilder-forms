<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Support\Arr;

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
 * `field` may be:
 *   - a payload key (`continue_anyway`, `ack_flag`)
 *   - a dotted path into payload/resolved (`resolved.user.meta.is_valid`)
 *   - a `{{token}}` resolved against the same context as checks
 *
 * Client may hide fields for UX; submit validation re-evaluates visibility with
 * server-enriched resolved meta (never trusts client “hidden” flags). Fields that
 * are still applicable (e.g. continue_anyway while training is invalid) stay in
 * the payload so on_submit OR checks can see the bypass.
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

        $rules = is_array($visibility['rules'] ?? null) ? array_values($visibility['rules']) : [];
        if ($rules === []) {
            // Conditional mode with no rules: hide for "when", show for "unless".
            return $mode !== 'when';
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
        $context = [
            'payload' => $payload,
            'fields' => $payload,
            'resolved' => $resolved,
        ];
        $actual = $this->resolveActual($field, $payload, $context);
        $expected = TokenResolver::resolve($expected, $context);

        return Comparison::evaluate($actual, $operator, $expected);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $context
     */
    private function resolveActual(string $field, array $payload, array $context): mixed
    {
        $trimmed = trim($field);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, '{{')) {
            return TokenResolver::resolve($trimmed, $context);
        }

        if (array_key_exists($trimmed, $payload)) {
            return $payload[$trimmed];
        }

        if (str_contains($trimmed, '.')) {
            return Arr::get($context, $trimmed);
        }

        return $payload[$trimmed] ?? null;
    }
}
