<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Tiny comparison helper shared by CheckEngine and FormGateNode.
 *
 * Kept inside Forms so CheckEngine works without Voodflow's ComparisonOperator.
 * Operators mirror common workflow semantics (eq, gte, contains, …).
 */
final class Comparison
{
    /**
     * Canonical operators exposed in Filament / FormGate selects.
     *
     * Keys must match what seeders and CheckEngine store (gte, is_true, …).
     * Symbol aliases like ">=" are accepted at evaluate-time and normalized on hydrate/save.
     *
     * @return array<string, string>
     */
    public static function selectOptions(): array
    {
        return [
            'eq' => '=',
            'neq' => '!=',
            'gt' => '>',
            'gte' => '>=',
            'lt' => '<',
            'lte' => '<=',
            'contains' => 'contains',
            'not_contains' => 'not contains',
            'starts_with' => 'starts with',
            'ends_with' => 'ends with',
            'in' => 'in list',
            'not_in' => 'not in list',
            'is_null' => 'is null',
            'is_not_null' => 'is not null',
            'is_empty' => 'empty',
            'is_not_empty' => 'not empty',
            'is_true' => 'is true',
            'is_false' => 'is false',
        ];
    }

    /**
     * Select options including the current stored value when it is unknown/legacy,
     * so Filament's in-rule validation cannot wipe a valid existing operator on save.
     *
     * @return array<string, string>
     */
    public static function selectOptionsFor(mixed $current): array
    {
        $options = self::selectOptions();
        $normalized = self::normalizeOperator($current);

        if ($normalized !== '' && ! array_key_exists($normalized, $options)) {
            $options[$normalized] = $normalized;
        }

        return $options;
    }

    /**
     * Map symbol / alias operators to the canonical slug used in schema JSON.
     */
    public static function normalizeOperator(mixed $operator): string
    {
        if ($operator === null) {
            return '';
        }

        $op = strtolower(trim((string) $operator));

        return match ($op) {
            '=', '==', 'equals' => 'eq',
            '!=', '<>', 'not_equals' => 'neq',
            '>', 'greater_than' => 'gt',
            '>=', 'greater_or_equal', 'greater_than_or_equal' => 'gte',
            '<', 'less_than' => 'lt',
            '<=', 'less_or_equal', 'less_than_or_equal' => 'lte',
            'like' => 'contains',
            'not_like' => 'not_contains',
            default => $op,
        };
    }

    public static function isKnownOperator(mixed $operator): bool
    {
        $normalized = self::normalizeOperator($operator);

        return $normalized !== '' && array_key_exists($normalized, self::selectOptions());
    }

    public static function requiresRightOperand(mixed $operator): bool
    {
        return ! in_array(self::normalizeOperator($operator), [
            'is_null',
            'is_not_null',
            'is_empty',
            'is_not_empty',
            'is_true',
            'is_false',
        ], true);
    }

    /**
     * @param  mixed  $left
     * @param  mixed  $right
     */
    public static function evaluate(mixed $left, string $operator, mixed $right): bool
    {
        $op = self::normalizeOperator($operator);

        return match ($op) {
            'eq' => self::looseEquals($left, $right),
            'neq' => ! self::looseEquals($left, $right),
            'gt' => self::toFloat($left) > self::toFloat($right),
            'gte' => self::toFloat($left) >= self::toFloat($right),
            'lt' => self::toFloat($left) < self::toFloat($right),
            'lte' => self::toFloat($left) <= self::toFloat($right),
            'contains' => str_contains(mb_strtolower((string) $left), mb_strtolower((string) $right)),
            'not_contains' => ! str_contains(mb_strtolower((string) $left), mb_strtolower((string) $right)),
            'starts_with' => str_starts_with(mb_strtolower((string) $left), mb_strtolower((string) $right)),
            'ends_with' => str_ends_with(mb_strtolower((string) $left), mb_strtolower((string) $right)),
            'in' => in_array($left, self::toList($right), false),
            'not_in' => ! in_array($left, self::toList($right), false),
            'is_null' => $left === null,
            'is_not_null' => $left !== null,
            'is_empty' => blank($left),
            'is_not_empty' => filled($left),
            'is_true' => (bool) filter_var($left, FILTER_VALIDATE_BOOLEAN),
            'is_false' => ! filter_var($left, FILTER_VALIDATE_BOOLEAN),
            default => false,
        };
    }

    private static function looseEquals(mixed $left, mixed $right): bool
    {
        if (is_numeric($left) && is_numeric($right)) {
            return (float) $left === (float) $right;
        }

        return (string) $left === (string) $right;
    }

    private static function toFloat(mixed $value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }

        return 0.0;
    }

    /**
     * @return list<mixed>
     */
    private static function toList(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }

        if (is_string($value)) {
            return array_values(array_filter(array_map('trim', explode(',', $value)), static fn (string $v): bool => $v !== ''));
        }

        return [$value];
    }
}
