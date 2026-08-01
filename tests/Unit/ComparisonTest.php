<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\VoodbuilderForms\Support\Comparison;

final class ComparisonTest extends TestCase
{
    public function test_numeric_gte(): void
    {
        $this->assertTrue(Comparison::evaluate(4, 'gte', 4));
        $this->assertTrue(Comparison::evaluate(5, 'gte', 4));
        $this->assertFalse(Comparison::evaluate(3, 'gte', 4));
    }

    public function test_equals_and_contains(): void
    {
        $this->assertTrue(Comparison::evaluate('a@b.c', 'eq', 'a@b.c'));
        $this->assertTrue(Comparison::evaluate('Hello World', 'contains', 'world'));
        $this->assertTrue(Comparison::evaluate('x', 'in', 'a,x,b'));
    }

    public function test_empty_operators(): void
    {
        $this->assertTrue(Comparison::evaluate(null, 'is_empty', null));
        $this->assertTrue(Comparison::evaluate('hi', 'is_not_empty', null));
    }
}
