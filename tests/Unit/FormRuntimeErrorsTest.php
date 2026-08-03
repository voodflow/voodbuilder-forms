<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormRuntimeErrors;

final class FormRuntimeErrorsTest extends TestCase
{
    public function test_partition_keeps_known_fields_out_of_form_summary(): void
    {
        $partitioned = FormRuntimeErrors::partition([
            'student_matricola' => ['Matricola studente non trovata.'],
            'form' => ['Something went wrong.'],
            'unknown_bag' => ['Orphan message'],
        ], ['student_matricola', 'teacher_matricola']);

        $this->assertSame(
            ['student_matricola' => ['Matricola studente non trovata.']],
            $partitioned['field_errors'],
        );
        $this->assertSame(
            ['Something went wrong.', 'Orphan message'],
            $partitioned['form_errors'],
        );
    }

    public function test_summary_message_omits_field_errors(): void
    {
        $fieldErrors = ['student_matricola' => ['Matricola studente non trovata.']];

        $this->assertSame(
            '',
            FormRuntimeErrors::summaryMessage($fieldErrors, [], 'Validation failed.'),
        );
        $this->assertSame(
            'Generic only',
            FormRuntimeErrors::summaryMessage($fieldErrors, ['Generic only'], 'Validation failed.'),
        );
        $this->assertSame(
            'Validation failed.',
            FormRuntimeErrors::summaryMessage([], [], 'Validation failed.'),
        );
    }

    public function test_verify_not_found_is_field_only(): void
    {
        $display = FormRuntimeErrors::forVerify(
            [
                'verify_error_message' => 'Matricola studente non trovata.',
                'verify_success_message' => 'OK',
            ],
            'student_matricola',
            false,
            [
                'blocked' => true,
                'log' => [
                    ['passed' => false, 'message' => 'Lo studente non ha completato la formazione base.'],
                ],
            ],
        );

        $this->assertSame('Matricola studente non trovata.', $display['message']);
        $this->assertSame(
            ['student_matricola' => ['Matricola studente non trovata.']],
            $display['field_errors'],
        );
        $this->assertSame([], $display['form_errors']);
        $this->assertSame(
            '',
            FormRuntimeErrors::summaryMessage($display['field_errors'], $display['form_errors'], $display['message']),
        );
    }

    public function test_verify_found_but_blocked_uses_check_message_on_field(): void
    {
        $display = FormRuntimeErrors::forVerify(
            [
                'verify_error_message' => 'Matricola studente non trovata.',
                'verify_success_message' => 'OK',
            ],
            'student_matricola',
            true,
            [
                'blocked' => true,
                'log' => [
                    ['passed' => false, 'message' => 'La formazione dello studente è scaduta o non valida.'],
                ],
            ],
        );

        $this->assertSame('La formazione dello studente è scaduta o non valida.', $display['message']);
        $this->assertSame(
            ['student_matricola' => ['La formazione dello studente è scaduta o non valida.']],
            $display['field_errors'],
        );
        $this->assertSame([], $display['form_errors']);
    }

    public function test_verify_success_clears_error_bags(): void
    {
        $display = FormRuntimeErrors::forVerify(
            ['verify_success_message' => 'Studente trovato.'],
            'student_matricola',
            true,
            ['blocked' => false, 'log' => []],
        );

        $this->assertSame('Studente trovato.', $display['message']);
        $this->assertSame([], $display['field_errors']);
        $this->assertSame([], $display['form_errors']);
    }
}
