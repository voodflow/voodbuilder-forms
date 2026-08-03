<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Enums\CheckTrigger;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\CheckEngine;

final class CheckEngineStepScopeTest extends TestCase
{
    private CheckEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new CheckEngine;
    }

    public function test_changed_field_skips_other_steps_teacher_check(): void
    {
        $form = $this->labAccessForm();
        $result = $this->engine->evaluate(
            $form,
            CheckTrigger::OnChange->value,
            [],
            $this->resolvedStudentOnly(),
            [],
            'student_matricola',
        );

        $this->assertFalse($result['blocked'], 'Student verify must not surface teacher block');
        $ids = array_column($result['log'], 'id');
        $this->assertContains('student_training', $ids);
        $this->assertNotContains('teacher_training', $ids);
        $this->assertTrue($this->logPassed($result['log'], 'student_training'));
    }

    public function test_scope_fields_on_student_step_ignores_teacher_gate(): void
    {
        $form = $this->labAccessForm();
        $result = $this->engine->evaluate(
            $form,
            CheckTrigger::OnChange->value,
            [],
            $this->resolvedStudentOnly(),
            [],
            null,
            ['student_matricola', 'continue_anyway'],
            'student',
        );

        $this->assertFalse($result['blocked']);
        $ids = array_column($result['log'], 'id');
        $this->assertContains('student_training', $ids);
        $this->assertNotContains('teacher_training', $ids);
    }

    public function test_unscoped_sweep_blocks_when_teacher_unresolved(): void
    {
        $form = $this->labAccessForm();
        $result = $this->engine->evaluate(
            $form,
            CheckTrigger::OnChange->value,
            [],
            $this->resolvedStudentOnly(),
            [],
            null,
        );

        $this->assertTrue($result['blocked']);
        $this->assertFalse($this->logPassed($result['log'], 'teacher_training'));
        $this->assertSame(
            'Docente non valido.',
            $this->logMessage($result['log'], 'teacher_training'),
        );
    }

    public function test_on_submit_still_blocks_invalid_teacher(): void
    {
        $form = $this->labAccessForm();
        $result = $this->engine->evaluate(
            $form,
            CheckTrigger::OnSubmit->value,
            [],
            $this->resolvedStudentOnly(),
            [],
        );

        $this->assertTrue($result['blocked']);
        $this->assertFalse($this->logPassed($result['log'], 'teacher_submit'));
    }

    public function test_scope_step_skips_check_bound_to_other_step(): void
    {
        $form = new Form;
        $form->forceFill([
            'id' => '00000000-0000-4000-8000-000000000099',
            'name' => 'Scoped',
            'slug' => 'scoped',
            'schema' => [
                'checks' => [
                    [
                        'id' => 'labs_only',
                        'when' => 'on_change',
                        'step' => 'labs',
                        'trigger_fields' => [],
                        'logic' => 'and',
                        'on_fail' => 'block',
                        'message' => 'Labs gate.',
                        'rules' => [
                            ['left' => '{{resolved.labs.value}}', 'operator' => 'is_not_empty', 'right' => null],
                        ],
                    ],
                ],
            ],
        ]);

        $passOnStudent = $this->engine->evaluate(
            $form,
            CheckTrigger::OnChange->value,
            [],
            [],
            [],
            null,
            ['student_matricola'],
            'student',
        );
        $this->assertFalse($passOnStudent['blocked']);
        $this->assertSame([], $passOnStudent['log']);

        $failOnLabs = $this->engine->evaluate(
            $form,
            CheckTrigger::OnChange->value,
            [],
            [],
            [],
            null,
            ['labs'],
            'labs',
        );
        $this->assertTrue($failOnLabs['blocked']);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvedStudentOnly(): array
    {
        return [
            'student_matricola' => [
                'value' => 'S1',
                'label' => 'Student',
                'meta' => ['training_valid' => true],
            ],
        ];
    }

    private function labAccessForm(): Form
    {
        $form = new Form;
        $form->forceFill([
            'id' => '00000000-0000-4000-8000-000000000001',
            'name' => 'Lab access',
            'slug' => 'lab-access',
            'schema' => [
                'checks' => [
                    [
                        'id' => 'student_training',
                        'when' => 'on_change',
                        'trigger_fields' => ['student_matricola', 'continue_anyway'],
                        'logic' => 'or',
                        'on_fail' => 'block',
                        'message' => 'Studente non abilitato.',
                        'rules' => [
                            ['left' => '{{resolved.student_matricola.meta.training_valid}}', 'operator' => 'is_true', 'right' => null],
                            ['left' => '{{fields.continue_anyway}}', 'operator' => 'is_true', 'right' => null],
                        ],
                    ],
                    [
                        'id' => 'teacher_training',
                        'when' => 'on_change',
                        'trigger_fields' => ['teacher_matricola'],
                        'logic' => 'and',
                        'on_fail' => 'block',
                        'message' => 'Docente non valido.',
                        'rules' => [
                            ['left' => '{{resolved.teacher_matricola.meta.training_valid}}', 'operator' => 'is_true', 'right' => null],
                        ],
                    ],
                    [
                        'id' => 'teacher_submit',
                        'when' => 'on_submit',
                        'trigger_fields' => [],
                        'logic' => 'and',
                        'on_fail' => 'block',
                        'message' => 'Docente richiesto in invio.',
                        'rules' => [
                            ['left' => '{{resolved.teacher_matricola.meta.training_valid}}', 'operator' => 'is_true', 'right' => null],
                        ],
                    ],
                ],
            ],
        ]);

        return $form;
    }

    /**
     * @param  list<array<string, mixed>>  $log
     */
    private function logPassed(array $log, string $id): bool
    {
        foreach ($log as $row) {
            if (($row['id'] ?? null) === $id) {
                return (bool) ($row['passed'] ?? false);
            }
        }

        return false;
    }

    /**
     * @param  list<array<string, mixed>>  $log
     */
    private function logMessage(array $log, string $id): ?string
    {
        foreach ($log as $row) {
            if (($row['id'] ?? null) === $id) {
                return isset($row['message']) ? (string) $row['message'] : null;
            }
        }

        return null;
    }
}
