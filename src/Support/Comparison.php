<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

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
            /** Left >= every value in Right (Right may be a list from multi-select meta). */
            'gte_all' => '≥ every value in list',
            'lte_all' => '≤ every value in list',
            'gt_all' => '> every value in list',
            'lt_all' => '< every value in list',
            'eq_all' => '= every value in list',
            /** Inverse of gte_all — true when Left fails at least one Right value (empty Right → false). */
            'not_gte_all' => 'fails ≥ on at least one list value',
            /** Date comparisons — Left is a date; Right is a date token/literal or “today”. */
            'date_before' => 'date before',
            'date_after' => 'date after',
            'date_on_or_before' => 'date on or before',
            'date_on_or_after' => 'date on or after',
            /** Left date falls within the next N days/weeks/months from today (not already past). */
            'within_days' => 'expires within N days',
            'within_weeks' => 'expires within N weeks',
            'within_months' => 'expires within N months',
            /** Inverse: pass when the date is outside the upcoming window (use with Warn for “expires soon”). */
            'not_within_days' => 'does not expire within N days',
            'not_within_weeks' => 'does not expire within N weeks',
            'not_within_months' => 'does not expire within N months',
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
            'every_gte', 'gte_every' => 'gte_all',
            'every_lte', 'lte_every' => 'lte_all',
            'every_gt', 'gt_every' => 'gt_all',
            'every_lt', 'lt_every' => 'lt_all',
            'every_eq', 'eq_every' => 'eq_all',
            'fails_gte_all', 'gte_all_fail' => 'not_gte_all',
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
     * Operators whose Right side is a plain number (N days/weeks/months), not a token.
     */
    public static function requiresNumericRight(mixed $operator): bool
    {
        return in_array(self::normalizeOperator($operator), [
            'within_days',
            'within_weeks',
            'within_months',
            'not_within_days',
            'not_within_weeks',
            'not_within_months',
        ], true);
    }

    public static function evaluate(mixed $left, string $operator, mixed $right): bool
    {
        $op = self::normalizeOperator($operator);

        return match ($op) {
            'eq' => self::looseEquals($left, $right),
            'neq' => ! self::looseEquals($left, $right),
            // Missing left is not comparable (avoids treating unset meta as 0 before verify).
            'gt' => self::hasNumericLeft($left) && self::toFloat($left) > self::toFloat($right),
            'gte' => self::hasNumericLeft($left) && self::toFloat($left) >= self::toFloat($right),
            'lt' => self::hasNumericLeft($left) && self::toFloat($left) < self::toFloat($right),
            'lte' => self::hasNumericLeft($left) && self::toFloat($left) <= self::toFloat($right),
            'contains' => self::stringContains((string) $left, (string) $right),
            'not_contains' => ! self::stringContains((string) $left, (string) $right),
            'starts_with' => self::stringNeedle((string) $right) !== ''
                && str_starts_with(mb_strtolower((string) $left), mb_strtolower((string) $right)),
            'ends_with' => self::stringNeedle((string) $right) !== ''
                && str_ends_with(mb_strtolower((string) $left), mb_strtolower((string) $right)),
            'in' => in_array($left, self::toList($right), false),
            'not_in' => ! in_array($left, self::toList($right), false),
            'is_null' => $left === null,
            'is_not_null' => $left !== null,
            'is_empty' => blank($left),
            'is_not_empty' => filled($left),
            'is_true' => (bool) filter_var($left, FILTER_VALIDATE_BOOLEAN),
            'is_false' => ! filter_var($left, FILTER_VALIDATE_BOOLEAN),
            'gte_all' => self::compareAll($left, $right, static fn (mixed $l, mixed $r): bool => self::toFloat($l) >= self::toFloat($r)),
            'lte_all' => self::compareAll($left, $right, static fn (mixed $l, mixed $r): bool => self::toFloat($l) <= self::toFloat($r)),
            'gt_all' => self::compareAll($left, $right, static fn (mixed $l, mixed $r): bool => self::toFloat($l) > self::toFloat($r)),
            'lt_all' => self::compareAll($left, $right, static fn (mixed $l, mixed $r): bool => self::toFloat($l) < self::toFloat($r)),
            'eq_all' => self::compareAll($left, $right, static fn (mixed $l, mixed $r): bool => self::looseEquals($l, $r)),
            'not_gte_all' => ! self::compareAll($left, $right, static fn (mixed $l, mixed $r): bool => self::toFloat($l) >= self::toFloat($r)),
            'date_before' => self::compareDates($left, $right, static fn (CarbonInterface $a, CarbonInterface $b): bool => $a->lt($b)),
            'date_after' => self::compareDates($left, $right, static fn (CarbonInterface $a, CarbonInterface $b): bool => $a->gt($b)),
            'date_on_or_before' => self::compareDates($left, $right, static fn (CarbonInterface $a, CarbonInterface $b): bool => $a->lte($b)),
            'date_on_or_after' => self::compareDates($left, $right, static fn (CarbonInterface $a, CarbonInterface $b): bool => $a->gte($b)),
            'within_days' => self::withinUpcoming($left, $right, 'day'),
            'within_weeks' => self::withinUpcoming($left, $right, 'week'),
            'within_months' => self::withinUpcoming($left, $right, 'month'),
            'not_within_days' => ! self::withinUpcoming($left, $right, 'day'),
            'not_within_weeks' => ! self::withinUpcoming($left, $right, 'week'),
            'not_within_months' => ! self::withinUpcoming($left, $right, 'month'),
            default => false,
        };
    }

    /**
     * Vacuous truth when the right-hand list is empty (no selected rooms → pass).
     *
     * @param  callable(mixed, mixed): bool  $predicate
     */
    private static function compareAll(mixed $left, mixed $right, callable $predicate): bool
    {
        $items = self::toList($right);
        if ($items === []) {
            return true;
        }

        foreach ($items as $item) {
            if (! $predicate($left, $item)) {
                return false;
            }
        }

        return true;
    }

    private static function looseEquals(mixed $left, mixed $right): bool
    {
        if (is_numeric($left) && is_numeric($right)) {
            return (float) $left === (float) $right;
        }

        return (string) $left === (string) $right;
    }

    /**
     * Empty needle must not match (PHP str_contains('', '') / haystack contains '' is true).
     */
    private static function stringNeedle(string $right): string
    {
        return mb_strtolower(trim($right));
    }

    private static function stringContains(string $left, string $right): bool
    {
        $needle = self::stringNeedle($right);
        if ($needle === '') {
            return false;
        }

        return str_contains(mb_strtolower($left), $needle);
    }

    private static function hasNumericLeft(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        return is_numeric($value);
    }

    private static function toFloat(mixed $value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }

        return 0.0;
    }

    /**
     * @param  callable(CarbonInterface, CarbonInterface): bool  $predicate
     */
    private static function compareDates(mixed $left, mixed $right, callable $predicate): bool
    {
        $a = self::toCarbon($left);
        $b = self::toCarbon($right) ?? now();

        if ($a === null) {
            return false;
        }

        return $predicate($a->copy()->startOfDay(), $b->copy()->startOfDay());
    }

    /**
     * True when Left is today or in the future and within N day/week/month units.
     */
    private static function withinUpcoming(mixed $left, mixed $right, string $unit): bool
    {
        $date = self::toCarbon($left);
        if ($date === null) {
            return false;
        }

        $n = max(0, (int) self::toFloat($right));
        $today = now()->startOfDay();
        $target = $date->copy()->startOfDay();

        if ($target->lt($today)) {
            return false;
        }

        $horizon = match ($unit) {
            'week' => $today->copy()->addWeeks($n),
            'month' => $today->copy()->addMonths($n),
            default => $today->copy()->addDays($n),
        };

        return $target->lte($horizon);
    }

    private static function toCarbon(mixed $value): ?CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $trimmed = strtolower(trim($value));
            if (in_array($trimmed, ['today', 'now', 'oggi'], true)) {
                return now();
            }
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return list<mixed>
     */
    private static function toList(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return array_values($value);
        }

        if (is_string($value)) {
            return array_values(array_filter(array_map('trim', explode(',', $value)), static fn (string $v): bool => $v !== ''));
        }

        return [$value];
    }
}
