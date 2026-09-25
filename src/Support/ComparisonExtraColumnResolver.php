<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Resolves comparison_list extra-column cell text.
 *
 * Reusable column schema (Filament / JSON):
 *   label          — header (required)
 *   value          — fallback for every status when status-specific text is empty
 *   value_pass     — when row status is pass
 *   value_fail     — when row status is fail
 *   value_bypass   — when row status is bypass
 *   value_rules[]  — optional extra conditions (append/replace):
 *     left, operator, right?, value, mode?=append|replace, when_status?=pass|fail|bypass|comma-list
 *
 * Tokens: {{resolved…}}, {{item.*}}, {{left}}, {{right}}, {{fields…}}
 */
final class ComparisonExtraColumnResolver
{
    /**
     * Keep columns that have a label and at least one value source.
     *
     * @param  list<mixed>  $columns
     * @return list<array<string, mixed>>
     */
    public static function normalizeList(array $columns): array
    {
        $out = [];
        foreach ($columns as $col) {
            if (! is_array($col)) {
                continue;
            }
            $normalized = self::normalize($col);
            if ($normalized === null) {
                continue;
            }
            $out[] = $normalized;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $column
     * @return array<string, mixed>|null
     */
    public static function normalize(array $column): ?array
    {
        $label = trim((string) ($column['label'] ?? ''));
        if ($label === '') {
            return null;
        }

        $value = trim((string) ($column['value'] ?? ''));
        $valuePass = trim((string) ($column['value_pass'] ?? ''));
        $valueFail = trim((string) ($column['value_fail'] ?? ''));
        $valueBypass = trim((string) ($column['value_bypass'] ?? ''));
        $rules = self::normalizeRules(is_array($column['value_rules'] ?? null) ? $column['value_rules'] : []);

        if ($value === '' && $valuePass === '' && $valueFail === '' && $valueBypass === '' && $rules === []) {
            return null;
        }

        return [
            'label' => $label,
            'value' => $value,
            'value_pass' => $valuePass,
            'value_fail' => $valueFail,
            'value_bypass' => $valueBypass,
            'value_rules' => $rules,
        ];
    }

    /**
     * @param  array<string, mixed>  $column  Normalized or raw column
     * @param  array<string, mixed>  $context  fields/payload/resolved/item/left/right
     */
    public static function resolve(array $column, string $status, array $context): string
    {
        $normalized = self::normalize($column);
        if ($normalized === null) {
            return '';
        }

        $status = match ($status) {
            'pass', 'fail', 'bypass' => $status,
            default => 'fail',
        };

        $statusKey = 'value_' . $status;
        $baseTpl = trim((string) ($normalized[$statusKey] ?? ''));
        if ($baseTpl === '') {
            $baseTpl = (string) ($normalized['value'] ?? '');
        }
        $base = self::stringify(TokenResolver::resolve($baseTpl, $context));

        $parts = [];
        foreach ($normalized['value_rules'] as $rule) {
            if (! self::ruleAppliesToStatus($rule, $status)) {
                continue;
            }

            $left = TokenResolver::resolve($rule['left'], $context);
            $right = array_key_exists('right', $rule)
                ? TokenResolver::resolve($rule['right'], $context)
                : null;

            if (! Comparison::evaluate($left, (string) $rule['operator'], $right)) {
                continue;
            }

            $text = self::stringify(TokenResolver::resolve((string) $rule['value'], $context));
            if ($text === '') {
                continue;
            }

            if (($rule['mode'] ?? 'append') === 'replace') {
                $base = $text;
                $parts = [];

                continue;
            }

            $parts[] = $text;
        }

        $out = [];
        if ($base !== '') {
            $out[] = $base;
        }
        foreach ($parts as $part) {
            if ($part !== '' && ! in_array($part, $out, true)) {
                $out[] = $part;
            }
        }

        return implode('; ', $out);
    }

    /**
     * @param  list<mixed>  $rules
     * @return list<array{left: mixed, operator: string, right: mixed, value: string, mode: string, when_status: string}>
     */
    private static function normalizeRules(array $rules): array
    {
        $out = [];
        foreach ($rules as $rule) {
            if (! is_array($rule)) {
                continue;
            }
            $value = trim((string) ($rule['value'] ?? ''));
            if ($value === '') {
                continue;
            }
            $operator = Comparison::normalizeOperator($rule['operator'] ?? 'eq');
            if ($operator === '') {
                $operator = 'eq';
            }
            $mode = strtolower(trim((string) ($rule['mode'] ?? 'append')));
            if ($mode !== 'replace') {
                $mode = 'append';
            }
            $out[] = [
                'left' => $rule['left'] ?? null,
                'operator' => $operator,
                'right' => $rule['right'] ?? null,
                'value' => $value,
                'mode' => $mode,
                'when_status' => strtolower(trim((string) ($rule['when_status'] ?? ''))),
            ];
        }

        return $out;
    }

    /**
     * @param  array{when_status?: string}  $rule
     */
    private static function ruleAppliesToStatus(array $rule, string $status): bool
    {
        $when = trim((string) ($rule['when_status'] ?? ''));
        if ($when === '') {
            return true;
        }

        $allowed = array_values(array_filter(array_map(
            static fn (string $s): string => trim($s),
            explode(',', $when),
        )));

        return $allowed === [] || in_array($status, $allowed, true);
    }

    private static function stringify(mixed $value): string
    {
        if (is_scalar($value) || $value === null) {
            return trim((string) ($value ?? ''));
        }

        return trim((string) (json_encode($value, JSON_UNESCAPED_UNICODE) ?: ''));
    }
}
