<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Support\Comparison;

/**
 * Ensures Checks / gates operators survive Filament hydrate → save without mutation.
 *
 * Regression: Select options omitted is_true, so Filament rejected it as invalid and
 * sibling rules could appear corrupted when saving a form with mixed gte + is_true rules.
 */
final class FormChecksOperatorRoundTripTest extends TestCase
{
    public function test_mutate_schema_before_save_preserves_gte_and_is_true(): void
    {
        $payload = [
            'schema' => [
                'checks' => [
                    [
                        'id' => 'student_base_training',
                        'label' => 'Formazione base studente',
                        'when' => 'on_change',
                        'trigger_fields' => 'student_matricola',
                        'logic' => 'and',
                        'on_fail' => 'block',
                        'message' => 'Base training required.',
                        'rules' => [
                            [
                                'left' => '{{resolved.student_matricola.meta.training_level}}',
                                'operator' => 'gte',
                                'right' => 1,
                            ],
                        ],
                    ],
                    [
                        'id' => 'student_training_valid',
                        'label' => 'Formazione studente non scaduta',
                        'when' => 'on_change',
                        'trigger_fields' => ['student_matricola'],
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
                    [
                        'id' => 'legacy_symbol_op',
                        'label' => 'Legacy >= symbol',
                        'when' => 'on_submit',
                        'trigger_fields' => [],
                        'logic' => 'and',
                        'on_fail' => 'block',
                        'message' => 'Level gate.',
                        'rules' => [
                            [
                                'left' => '{{resolved.student_matricola.meta.training_level}}',
                                'operator' => '>=',
                                'right' => '1',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $saved = FormResource::mutateSchemaBeforeSave($payload);

        $checks = $saved['schema']['checks'];
        $this->assertSame('gte', $checks[0]['rules'][0]['operator']);
        $this->assertSame(1, $checks[0]['rules'][0]['right']);
        $this->assertSame(['student_matricola'], $checks[0]['trigger_fields']);

        $this->assertSame('is_true', $checks[1]['rules'][0]['operator']);
        $this->assertNull($checks[1]['rules'][0]['right']);
        $this->assertSame(
            '{{resolved.student_matricola.meta.training_valid}}',
            $checks[1]['rules'][0]['left'],
        );

        // Symbol aliases normalize to canonical slugs; they are not rewritten to is_true.
        $this->assertSame('gte', $checks[2]['rules'][0]['operator']);
        $this->assertSame('1', $checks[2]['rules'][0]['right']);
    }

    public function test_filament_select_options_accept_mixed_rule_operators(): void
    {
        foreach (['gte', 'is_true', '>='] as $stored) {
            $options = Comparison::selectOptionsFor($stored);
            $key = Comparison::normalizeOperator($stored);
            $this->assertArrayHasKey($key, $options, "Operator [{$stored}] missing from Select options");
            $this->assertTrue(Comparison::isKnownOperator($stored));
        }
    }
}
