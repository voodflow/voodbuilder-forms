<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use Carbon\Carbon;
use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\Comparison;

final class ComparisonTest extends TestCase
{
    public function test_numeric_gte(): void
    {
        $this->assertTrue(Comparison::evaluate(4, 'gte', 4));
        $this->assertTrue(Comparison::evaluate(5, 'gte', 4));
        $this->assertFalse(Comparison::evaluate(3, 'gte', 4));
        $this->assertTrue(Comparison::evaluate(5, '>=', 4));
    }

    public function test_equals_and_contains(): void
    {
        $this->assertTrue(Comparison::evaluate('a@b.c', 'eq', 'a@b.c'));
        $this->assertTrue(Comparison::evaluate('Hello World', 'contains', 'world'));
        $this->assertFalse(Comparison::evaluate('Hello World', 'contains', ''));
        $this->assertFalse(Comparison::evaluate('', 'contains', 'Sara'));
        $this->assertTrue(Comparison::evaluate('x', 'in', 'a,x,b'));
    }

    public function test_empty_operators(): void
    {
        $this->assertTrue(Comparison::evaluate(null, 'is_empty', null));
        $this->assertTrue(Comparison::evaluate('hi', 'is_not_empty', null));
    }

    public function test_boolean_operators(): void
    {
        $this->assertTrue(Comparison::evaluate(true, 'is_true', null));
        $this->assertTrue(Comparison::evaluate('1', 'is_true', null));
        $this->assertFalse(Comparison::evaluate(false, 'is_true', null));
        $this->assertTrue(Comparison::evaluate(false, 'is_false', null));
    }

    public function test_gte_all_against_list(): void
    {
        $this->assertTrue(Comparison::evaluate(5, 'gte_all', [1, 4, 5]));
        $this->assertFalse(Comparison::evaluate(3, 'gte_all', [1, 4, 5]));
        $this->assertTrue(Comparison::evaluate(3, 'gte_all', []));
        $this->assertTrue(Comparison::evaluate(4, 'gte_all', 4));
        $this->assertTrue(Comparison::evaluate(5, 'every_gte', [2, 3]));
        $this->assertFalse(Comparison::evaluate(3, 'not_gte_all', []));
        $this->assertFalse(Comparison::evaluate(3, 'not_gte_all', null));
        $this->assertTrue(Comparison::evaluate(3, 'not_gte_all', [1, 4, 5]));
        $this->assertFalse(Comparison::evaluate(5, 'not_gte_all', [1, 4, 5]));
        $this->assertSame('gte_all', Comparison::normalizeOperator('gte_every'));
        $this->assertSame('not_gte_all', Comparison::normalizeOperator('fails_gte_all'));
    }

    public function test_normalize_operator_aliases(): void
    {
        $this->assertSame('gte', Comparison::normalizeOperator('>='));
        $this->assertSame('gte', Comparison::normalizeOperator('gte'));
        $this->assertSame('gte', Comparison::normalizeOperator(' greater_or_equal '));
        $this->assertSame('is_true', Comparison::normalizeOperator('is_true'));
        $this->assertSame('eq', Comparison::normalizeOperator('=='));
    }

    public function test_select_options_include_boolean_and_preserve_current(): void
    {
        $options = Comparison::selectOptions();
        $this->assertArrayHasKey('gte', $options);
        $this->assertArrayHasKey('is_true', $options);
        $this->assertArrayHasKey('is_false', $options);
        $this->assertSame('>=', $options['gte']);

        $withLegacy = Comparison::selectOptionsFor('custom_op');
        $this->assertArrayHasKey('custom_op', $withLegacy);
        $this->assertArrayHasKey('gte', $withLegacy);

        $withAlias = Comparison::selectOptionsFor('>=');
        $this->assertArrayHasKey('gte', $withAlias);
        $this->assertArrayNotHasKey('>=', $withAlias);
    }

    public function test_requires_right_operand(): void
    {
        $this->assertTrue(Comparison::requiresRightOperand('gte'));
        $this->assertTrue(Comparison::requiresRightOperand('>='));
        $this->assertFalse(Comparison::requiresRightOperand('is_true'));
        $this->assertFalse(Comparison::requiresRightOperand('is_empty'));
    }

    public function test_date_and_within_operators(): void
    {
        $today = Carbon::now()->startOfDay();
        $inTenDays = $today->copy()->addDays(10)->toDateString();
        $inFortyDays = $today->copy()->addDays(40)->toDateString();
        $yesterday = $today->copy()->subDay()->toDateString();

        $this->assertTrue(Comparison::evaluate($inTenDays, 'date_after', 'today'));
        $this->assertTrue(Comparison::evaluate($yesterday, 'date_before', 'today'));
        $this->assertTrue(Comparison::evaluate($inTenDays, 'within_days', 30));
        $this->assertFalse(Comparison::evaluate($inFortyDays, 'within_days', 30));
        $this->assertFalse(Comparison::evaluate($yesterday, 'within_days', 30));
        $this->assertFalse(Comparison::evaluate($inTenDays, 'not_within_days', 30));
        $this->assertTrue(Comparison::evaluate($inFortyDays, 'not_within_days', 30));
        $this->assertTrue(Comparison::evaluate($yesterday, 'not_within_days', 30));
        $this->assertTrue(Comparison::requiresNumericRight('within_weeks'));
        $this->assertTrue(Comparison::requiresNumericRight('not_within_days'));
        $this->assertFalse(Comparison::requiresNumericRight('date_before'));
        $this->assertArrayHasKey('within_days', Comparison::selectOptions());
        $this->assertArrayHasKey('not_within_days', Comparison::selectOptions());
        $this->assertArrayHasKey('date_before', Comparison::selectOptions());
    }
}
