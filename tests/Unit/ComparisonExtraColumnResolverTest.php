<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\ComparisonExtraColumnResolver;

final class ComparisonExtraColumnResolverTest extends TestCase
{
    public function test_resolves_status_specific_values(): void
    {
        $col = [
            'label' => 'Motivazione',
            'value' => 'fallback',
            'value_pass' => '—',
            'value_fail' => 'livello formazione inadeguato',
            'value_bypass' => 'garantito manualmente',
        ];

        $ctx = ['resolved' => [], 'item' => ['label' => 'Lab']];

        $this->assertSame('—', ComparisonExtraColumnResolver::resolve($col, 'pass', $ctx));
        $this->assertSame('livello formazione inadeguato', ComparisonExtraColumnResolver::resolve($col, 'fail', $ctx));
        $this->assertSame('garantito manualmente', ComparisonExtraColumnResolver::resolve($col, 'bypass', $ctx));
    }

    public function test_falls_back_to_value_when_status_empty(): void
    {
        $col = [
            'label' => 'Livello',
            'value' => '{{resolved.student.meta.training_level}}',
        ];

        $text = ComparisonExtraColumnResolver::resolve($col, 'fail', [
            'resolved' => ['student' => ['meta' => ['training_level' => 5]]],
        ]);

        $this->assertSame('5', $text);
    }

    public function test_appends_matching_value_rules(): void
    {
        $col = [
            'label' => 'Motivazione',
            'value_fail' => 'livello formazione inadeguato',
            'value_rules' => [
                [
                    'left' => '{{resolved.student.meta.training_valid}}',
                    'operator' => 'is_false',
                    'value' => 'scadenza formazione',
                    'mode' => 'append',
                ],
            ],
        ];

        $text = ComparisonExtraColumnResolver::resolve($col, 'fail', [
            'resolved' => ['student' => ['meta' => ['training_valid' => false]]],
        ]);

        $this->assertSame('livello formazione inadeguato; scadenza formazione', $text);
    }

    public function test_pass_with_empty_base_shows_only_appended_expiry(): void
    {
        $col = [
            'label' => 'Motivazione',
            'value_pass' => '',
            'value_fail' => 'livello formazione inadeguato',
            'value_bypass' => 'garantito manualmente',
            'value_rules' => [
                [
                    'left' => '{{resolved.student_matricola.meta.training_status}}',
                    'operator' => 'eq',
                    'right' => 'expired',
                    'value' => 'scadenza formazione studente',
                    'mode' => 'append',
                ],
            ],
        ];

        $expired = ComparisonExtraColumnResolver::resolve($col, 'pass', [
            'resolved' => ['student_matricola' => ['meta' => [
                'training_status' => 'expired',
                'training_valid' => false,
                'training_level' => 4,
            ]]],
        ]);
        $this->assertSame('scadenza formazione studente', $expired);

        $untrained = ComparisonExtraColumnResolver::resolve($col, 'fail', [
            'resolved' => ['student_matricola' => ['meta' => [
                'training_status' => 'none',
                'training_valid' => false,
                'training_level' => 0,
            ]]],
        ]);
        $this->assertSame('livello formazione inadeguato', $untrained);
    }

    public function test_replace_mode_overrides_status_text(): void
    {
        $col = [
            'label' => 'Motivazione',
            'value_fail' => 'livello formazione inadeguato',
            'value_rules' => [
                [
                    'left' => '{{resolved.student.meta.training_valid}}',
                    'operator' => 'is_false',
                    'value' => 'solo scadenza',
                    'mode' => 'replace',
                ],
            ],
        ];

        $text = ComparisonExtraColumnResolver::resolve($col, 'fail', [
            'resolved' => ['student' => ['meta' => ['training_valid' => false]]],
        ]);

        $this->assertSame('solo scadenza', $text);
    }

    public function test_when_status_limits_rules(): void
    {
        $col = [
            'label' => 'Motivazione',
            'value_pass' => '—',
            'value_fail' => 'livello',
            'value_rules' => [
                [
                    'left' => '{{resolved.student.meta.training_valid}}',
                    'operator' => 'is_false',
                    'value' => 'scadenza',
                    'mode' => 'append',
                    'when_status' => 'fail',
                ],
            ],
        ];

        $ctx = ['resolved' => ['student' => ['meta' => ['training_valid' => false]]]];

        $this->assertSame('—', ComparisonExtraColumnResolver::resolve($col, 'pass', $ctx));
        $this->assertSame('livello; scadenza', ComparisonExtraColumnResolver::resolve($col, 'fail', $ctx));
    }

    public function test_normalize_list_drops_empty_columns(): void
    {
        $normalized = ComparisonExtraColumnResolver::normalizeList([
            ['label' => 'Ok', 'value' => 'x'],
            ['label' => 'Empty'],
            ['label' => 'Rules only', 'value_rules' => [
                ['left' => '{{a}}', 'operator' => 'is_true', 'value' => 'yes'],
            ]],
        ]);

        $this->assertCount(2, $normalized);
        $this->assertSame('Ok', $normalized[0]['label']);
        $this->assertSame('Rules only', $normalized[1]['label']);
    }
}
