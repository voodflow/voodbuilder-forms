<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\ComparisonListEngine;

final class ComparisonListEngineTest extends TestCase
{
    public function test_builds_pass_and_fail_rows_from_items(): void
    {
        $engine = new ComparisonListEngine;
        $field = [
            'name' => 'labs_student_access',
            'type' => 'comparison_list',
            'source_field' => 'labs',
            'compare_left' => '{{resolved.student_matricola.meta.training_level}}',
            'compare_meta' => 'required_level',
            'operator' => 'gte',
            'row_pass' => '{{item.label}} — livello richiesto {{item.meta.required_level}} — studente può accedere',
            'row_fail' => '{{item.label}} — livello richiesto {{item.meta.required_level}} — studente non può accedere',
        ];

        $rows = $engine->rows($field, [], [
            'student_matricola' => [
                'value' => 'S1',
                'label' => 'S1',
                'meta' => ['training_level' => 4],
            ],
            'labs' => [
                'value' => ['L1', 'L2'],
                'label' => 'Lab 1, Lab 2',
                'items' => [
                    ['value' => 'L1', 'label' => 'Laboratorio 1', 'meta' => ['required_level' => 1]],
                    ['value' => 'L2', 'label' => 'Laboratorio 2', 'meta' => ['required_level' => 8]],
                ],
                'meta' => ['required_level' => [1, 8]],
            ],
        ]);

        $this->assertCount(2, $rows);
        $this->assertTrue($rows[0]['passed']);
        $this->assertSame(
            'Laboratorio 1 — livello richiesto 1 — studente può accedere',
            $rows[0]['text'],
        );
        $this->assertFalse($rows[1]['passed']);
        $this->assertSame(
            'Laboratorio 2 — livello richiesto 8 — studente non può accedere',
            $rows[1]['text'],
        );
    }

    public function test_bypass_shows_manual_override_status(): void
    {
        $engine = new ComparisonListEngine;
        $field = [
            'name' => 'labs_student_access',
            'type' => 'comparison_list',
            'source_field' => 'labs',
            'compare_left' => '{{resolved.student_matricola.meta.training_level}}',
            'compare_meta' => 'required_level',
            'operator' => 'gte',
            'bypass_fields' => ['continue_anyway_labs'],
            'result_pass' => 'può accedere',
            'result_fail' => 'non può accedere',
            'result_bypass' => 'garantito manualmente',
            'row_pass' => '{{item.label}} — può accedere',
            'row_fail' => '{{item.label}} — non può accedere',
            'row_bypass' => '{{item.label}} — garantito manualmente',
        ];

        $rows = $engine->rows($field, ['continue_anyway_labs' => true], [
            'student_matricola' => [
                'value' => 'S1',
                'meta' => ['training_level' => 1],
            ],
            'labs' => [
                'items' => [
                    ['value' => 'L2', 'label' => 'Lab alto', 'meta' => ['required_level' => 8]],
                ],
            ],
        ]);

        $this->assertCount(1, $rows);
        $this->assertTrue($rows[0]['bypass']);
        $this->assertSame('bypass', $rows[0]['status']);
        $this->assertTrue($rows[0]['passed']);
        $this->assertSame('Lab alto — garantito manualmente', $rows[0]['text']);
    }

    public function test_student_training_bypass_does_not_override_lab_level_fail(): void
    {
        $engine = new ComparisonListEngine;
        $field = [
            'name' => 'labs_student_access',
            'type' => 'comparison_list',
            'source_field' => 'labs',
            'compare_left' => '{{resolved.student_matricola.meta.training_level}}',
            'compare_meta' => 'required_level',
            'operator' => 'gte',
            // Only Locali-step checkbox — student continue_anyway is for expiry gates.
            'bypass_fields' => ['continue_anyway_labs'],
            'row_pass' => 'ok',
            'row_fail' => 'fail',
            'row_bypass' => 'bypass',
        ];

        $rows = $engine->rows($field, [
            'continue_anyway' => true,
            'continue_anyway_labs' => false,
        ], [
            'student_matricola' => [
                'meta' => ['training_level' => 4],
            ],
            'labs' => [
                'items' => [
                    ['value' => 'L7', 'label' => 'Staminali', 'meta' => ['required_level' => 7]],
                ],
            ],
        ]);

        $this->assertCount(1, $rows);
        $this->assertFalse($rows[0]['bypass']);
        $this->assertSame('fail', $rows[0]['status']);
        $this->assertSame('fail', $rows[0]['text']);
    }

    public function test_empty_items_returns_no_rows(): void
    {
        $engine = new ComparisonListEngine;
        $rows = $engine->rows([
            'type' => 'comparison_list',
            'source_field' => 'labs',
            'compare_left' => '{{resolved.student_matricola.meta.training_level}}',
        ], [], [
            'labs' => ['value' => [], 'items' => [], 'meta' => []],
        ]);

        $this->assertSame([], $rows);
    }
}
