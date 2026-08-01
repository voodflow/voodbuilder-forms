<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

/**
 * Tiny comparison helper shared by CheckEngine and FormGateNode.
 *
 * Kept inside Forms so CheckEngine works without Voodflow's ComparisonOperator.
 * Operators mirror common workflow semantics (eq, gte, contains, …).
 */
final class Comparison
{
    /**
     * @param  mixed  $left
     * @param  mixed  $right
     */
    public static function evaluate(mixed $left, string $operator, mixed $right): bool
    {
        $op = strtolower(trim($operator));

        return match ($op) {
            '=', '==', 'eq', 'equals' => self::looseEquals($left, $right),
            '!=', '<>', 'neq', 'not_equals' => ! self::looseEquals($left, $right),
            '>', 'gt', 'greater_than' => self::toFloat($left) > self::toFloat($right),
            '>=', 'gte', 'greater_or_equal' => self::toFloat($left) >= self::toFloat($right),
            '<', 'lt', 'less_than' => self::toFloat($left) < self::toFloat($right),
            '<=', 'lte', 'less_or_equal' => self::toFloat($left) <= self::toFloat($right),
            'contains', 'like' => str_contains(mb_strtolower((string) $left), mb_strtolower((string) $right)),
            'not_contains', 'not_like' => ! str_contains(mb_strtolower((string) $left), mb_strtolower((string) $right)),
            'starts_with' => str_starts_with(mb_strtolower((string) $left), mb_strtolower((string) $right)),
            'ends_with' => str_ends_with(mb_strtolower((string) $left), mb_strtolower((string) $right)),
            'in' => in_array($left, self::toList($right), false),
            'not_in' => ! in_array($left, self::toList($right), false),
            'is_null' => $left === null,
            'is_not_null' => $left !== null,
            'is_empty' => blank($left),
            'is_not_empty' => filled($left),
            'is_true' => filter_var($left, FILTER_VALIDATE_BOOLEAN),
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
