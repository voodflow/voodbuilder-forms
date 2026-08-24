<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Support\Comparison;

/**
 * Ensures rule AST operators survive Filament hydrate → save without mutation.
 */
final class FormChecksOperatorRoundTripTest extends TestCase
{
    public function test_mutate_schema_before_save_normalizes_rules_ast(): void
    {
        $payload = [
            'schema' => [
                'rules' => [
                    [
                        'id' => 'student_base_training',
                        'name' => 'Formazione base studente',
                        'conditions' => [
                            'operator' => 'and',
                            'rules' => [
                                [
                                    'field' => '{{resolved.student_matricola.meta.training_level}}',
                                    'operator' => 'lt',
                                    'value' => 1,
                                ],
                            ],
                        ],
                        'actions' => [
                            ['type' => 'block'],
                            ['type' => 'show_message', 'message' => 'Base training required.'],
                        ],
                        'evaluate_on' => ['on_change', 'on_submit'],
                    ],
                    [
                        'id' => 'legacy_symbol_op',
                        'name' => 'Legacy >= symbol',
                        'conditions' => [
                            'operator' => 'and',
                            'rules' => [
                                [
                                    'field' => '{{resolved.student_matricola.meta.training_level}}',
                                    'operator' => '>=',
                                    'value' => '1',
                                ],
                            ],
                        ],
                        'actions' => [
                            ['type' => 'block'],
                        ],
                        'evaluate_on' => ['on_submit'],
                    ],
                ],
            ],
        ];

        $saved = FormResource::mutateSchemaBeforeSave($payload);

        $this->assertArrayHasKey('rules', $saved['schema']);
        $this->assertArrayNotHasKey('checks', $saved['schema']);

        $rules = $saved['schema']['rules'];
        $this->assertSame('lt', $rules[0]['conditions']['rules'][0]['operator']);
        $this->assertSame(1, $rules[0]['conditions']['rules'][0]['value']);
        $this->assertSame('gte', $rules[1]['conditions']['rules'][0]['operator']);
    }

    public function test_legacy_checks_migrate_to_rules_on_save(): void
    {
        $payload = [
            'schema' => [
                'checks' => [
                    [
                        'id' => 'student_training_valid',
                        'label' => 'Formazione studente',
                        'when' => 'on_change',
                        'logic' => 'and',
                        'on_fail' => 'block',
                        'message' => 'Training expired.',
                        'rules' => [
                            [
                                'left' => '{{resolved.student_matricola.meta.training_valid}}',
                                'operator' => 'is_true',
                                'right' => null,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $saved = FormResource::mutateSchemaBeforeSave($payload);
        $this->assertArrayNotHasKey('checks', $saved['schema']);
        $this->assertNotEmpty($saved['schema']['rules']);
        $this->assertSame('student_training_valid', $saved['schema']['rules'][0]['id']);
        // Legacy pass-when is_true → AST fire-when is_false
        $this->assertSame('is_false', $saved['schema']['rules'][0]['conditions']['rules'][0]['operator']);
    }

    public function test_filament_select_options_accept_mixed_rule_operators(): void
    {
        foreach (['gte', 'is_true', '>=', 'lt', 'is_false', 'not_gte_all'] as $stored) {
            $options = Comparison::selectOptionsFor($stored);
            $key = Comparison::normalizeOperator($stored);
            $this->assertArrayHasKey($key, $options, "Operator [{$stored}] missing from Select options");
        }
    }
}
