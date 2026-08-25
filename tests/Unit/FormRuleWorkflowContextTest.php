<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormRuleWorkflowContext;

final class FormRuleWorkflowContextTest extends TestCase
{
    public function test_builds_student_subject_and_flags_for_notifications(): void
    {
        $form = new Form;
        $form->forceFill([
            'id' => '11111111-1111-1111-1111-111111111111',
            'name' => 'Accesso locali — Steps',
            'slug' => 'accesso-locali-steps',
        ]);
        $form->exists = true;

        $context = FormRuleWorkflowContext::build(
            $form,
            ['id' => 'student_base_training', 'name' => 'Formazione base studente (o bypass)'],
            ['branch' => 'then', 'severity' => 'pass', 'message' => 'Livello insufficiente'],
            [
                'student_matricola' => 'S10001',
                'continue_anyway' => false,
            ],
            [
                'student_matricola' => [
                    'value' => 'S10001',
                    'meta' => [
                        'first_name' => 'Marco',
                        'last_name' => 'Rossi',
                        'email' => 'marco.rossi@example.com',
                        'training_level' => 0,
                        'training_expires_at' => '2027-06-01',
                    ],
                ],
            ],
        );

        $this->assertSame('Marco Rossi', $context['student']['full_name']);
        $this->assertSame('S10001', $context['student']['matricola']);
        $this->assertSame(0, $context['student']['training_level']);
        $this->assertFalse($context['flags']['continue_anyway']);
        $this->assertSame('Formazione base studente (o bypass)', $context['rule_name']);
        $this->assertSame('Marco Rossi', $context['data'][0]['student']['full_name']);
    }

    public function test_subject_from_verify_field_returns_empty_when_missing(): void
    {
        $this->assertSame([], FormRuleWorkflowContext::subjectFromVerifyField([], [], 'student_matricola', 'student'));
    }
}
