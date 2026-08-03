<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Support\Arr;

/**
 * Builds per-item comparison rows for display-only comparison_list fields.
 *
 * Field schema (Filament-configurable):
 *   source_field  — tags/multi field whose resolved.*.items to iterate
 *   compare_left  — token, e.g. {{resolved.student_matricola.meta.training_level}}
 *   compare_meta  — meta key on each item (default required_level)
 *   operator      — Comparison op per item (default gte)
 *   row_pass / row_fail — templates with {{item.label}}, {{item.meta.*}}, {{left}}, {{right}}
 *   empty_text    — shown when there are no items
 */
final class ComparisonListEngine
{
    /**
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @return list<array{passed: bool, text: string, value: mixed, label: string}>
     */
    public function rows(array $field, array $payload, array $resolved): array
    {
        $source = trim((string) ($field['source_field'] ?? ''));
        if ($source === '') {
            return [];
        }

        $items = $resolved[$source]['items'] ?? null;
        if (! is_array($items) || $items === []) {
            return [];
        }

        $metaKey = trim((string) ($field['compare_meta'] ?? 'required_level'));
        if ($metaKey === '') {
            $metaKey = 'required_level';
        }

        $operator = (string) ($field['operator'] ?? 'gte');
        $passTpl = (string) ($field['row_pass'] ?? '{{item.label}} — OK');
        $failTpl = (string) ($field['row_fail'] ?? '{{item.label}} — FAIL');

        $context = [
            'fields' => $payload,
            'payload' => $payload,
            'resolved' => $resolved,
        ];
        $left = TokenResolver::resolve((string) ($field['compare_left'] ?? ''), $context);

        $rows = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $right = $metaKey !== '' ? Arr::get($item, 'meta.'.$metaKey) : null;
            $passed = Comparison::evaluate($left, $operator, $right);
            $itemContext = array_merge($context, [
                'item' => $item,
                'left' => $left,
                'right' => $right,
            ]);
            $text = TokenResolver::resolve($passed ? $passTpl : $failTpl, $itemContext);

            $rows[] = [
                'passed' => $passed,
                'text' => is_scalar($text) || $text === null ? (string) ($text ?? '') : (json_encode($text, JSON_UNESCAPED_UNICODE) ?: ''),
                'value' => $item['value'] ?? null,
                'label' => (string) ($item['label'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @return array<string, list<array{passed: bool, text: string, value: mixed, label: string}>>
     */
    public function evaluateAll(array $fields, array $payload, array $resolved): array
    {
        $out = [];
        foreach ($fields as $field) {
            if (! is_array($field) || ($field['type'] ?? '') !== 'comparison_list') {
                continue;
            }
            $name = (string) ($field['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $out[$name] = $this->rows($field, $payload, $resolved);
        }

        return $out;
    }
}
