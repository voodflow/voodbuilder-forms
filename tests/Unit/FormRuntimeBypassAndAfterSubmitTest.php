<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormComposableArchitecture;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\VisibilityEngine;

/**
 * Bypass clear-on-hide / after-submit contracts (runtime JS + schema defaults).
 */
final class FormRuntimeBypassAndAfterSubmitTest extends TestCase
{
    public function test_runtime_skips_clear_when_panel_hidden(): void
    {
        $path = dirname(__DIR__, 2) . '/resources/js/runtime/form-runtime.js';
        $this->assertFileExists($path);
        $source = (string) file_get_contents($path);

        $this->assertStringContainsString('panel && panel.hidden', $source);
        $this->assertStringContainsString('clearStaleCheckErrors', $source);
        $this->assertStringContainsString('resetFormAfterSubmit', $source);
        $this->assertStringContainsString('lockFormAfterSubmit', $source);
        $this->assertStringContainsString('showSuccessResult', $source);
        $this->assertStringContainsString('submitAnotherResponse', $source);
        $this->assertStringContainsString('data-vforms-form-result', $source);
        $this->assertStringContainsString("after_submit) || 'reset'", $source);
        $this->assertStringContainsString("strategy === 'lock'", $source);
        $this->assertStringContainsString('_vformsShowStep', $source);
        $this->assertStringContainsString("t.type === 'checkbox'", $source);
        $this->assertStringContainsString('runChecks(t.name)', $source);
        $this->assertStringContainsString('gte_all', $source);
        $this->assertStringContainsString('not_gte_all', $source);
        $this->assertStringContainsString('resolveVisibilityExpected', $source);
        $this->assertStringContainsString('extra_columns', $source);
        $this->assertStringContainsString('resolveExtraColumnCell', $source);
        $this->assertStringContainsString('value_pass', $source);
        $this->assertStringContainsString('value_rules', $source);
        $this->assertStringContainsString('extraColumns.forEach', $source);
    }

    public function test_labs_bypass_visible_when_level_insufficient(): void
    {
        $engine = new VisibilityEngine;
        $field = [
            'name' => 'continue_anyway_labs',
            'type' => 'checkbox',
            'visibility' => [
                'mode' => 'when',
                'logic' => 'or',
                'rules' => [
                    [
                        'field' => '{{resolved.student_matricola.meta.training_level}}',
                        'operator' => 'not_gte_all',
                        'value' => '{{resolved.labs.meta.required_level}}',
                    ],
                    [
                        'field' => '{{resolved.teacher_matricola.meta.training_level}}',
                        'operator' => 'not_gte_all',
                        'value' => '{{resolved.labs.meta.required_level}}',
                    ],
                ],
            ],
        ];

        $resolvedOk = [
            'student_matricola' => ['meta' => ['training_level' => 5]],
            'teacher_matricola' => ['meta' => ['training_level' => 5]],
            'labs' => ['meta' => ['required_level' => [1, 2]]],
        ];
        $resolvedFail = [
            'student_matricola' => ['meta' => ['training_level' => 1]],
            'teacher_matricola' => ['meta' => ['training_level' => 5]],
            'labs' => ['meta' => ['required_level' => [1, 8]]],
        ];

        $this->assertFalse($engine->isVisible($field, ['labs' => []], $resolvedOk));
        $this->assertTrue($engine->isVisible($field, ['labs' => ['L2']], $resolvedFail));
        $this->assertFalse($engine->isVisible($field, ['labs' => []], [
            'student_matricola' => ['meta' => ['training_level' => 1]],
            'teacher_matricola' => ['meta' => ['training_level' => 1]],
            'labs' => ['meta' => ['required_level' => []]],
        ]));
        $this->assertFalse($engine->isVisible($field, [], []));
    }

    public function test_schema_defaults_after_submit_reset(): void
    {
        $settings = FormSchemaDefaults::settings();
        $this->assertSame(FormComposableArchitecture::AFTER_SUBMIT_RESET, $settings['after_submit']);
        $this->assertSame('reset', FormComposableArchitecture::AFTER_SUBMIT_RESET);
        $this->assertSame('lock', FormComposableArchitecture::AFTER_SUBMIT_LOCK);
        $this->assertSame('redirect', FormComposableArchitecture::AFTER_SUBMIT_REDIRECT);
    }

    public function test_visibility_keeps_bypass_applicable_with_resolved_meta(): void
    {
        $engine = new VisibilityEngine;
        $field = [
            'name' => 'continue_anyway',
            'type' => 'checkbox',
            'visibility' => [
                'mode' => 'when',
                'logic' => 'or',
                'rules' => [
                    ['field' => 'resolved.student_matricola.meta.training_level', 'operator' => 'lt', 'value' => 1],
                    ['field' => 'resolved.student_matricola.meta.training_expires_at', 'operator' => 'date_before', 'value' => 'today'],
                ],
            ],
        ];

        $resolvedInvalid = [
            'student_matricola' => ['meta' => ['training_level' => 0, 'training_expires_at' => '2030-01-01']],
        ];

        // Empty resolved (pre-enrich) would incorrectly hide and strip the bypass.
        $this->assertFalse($engine->isVisible($field, ['continue_anyway' => true], []));
        $this->assertTrue($engine->isVisible($field, ['continue_anyway' => true], $resolvedInvalid));

        // Simulate submit filter: keep key only when visible after enrich.
        $input = ['continue_anyway' => true, 'student_matricola' => 'S1'];
        $allowed = [];
        if ($engine->isVisible($field, $input, $resolvedInvalid)) {
            $allowed[] = 'continue_anyway';
        }
        $kept = array_intersect_key($input, array_flip($allowed));
        $this->assertTrue($kept['continue_anyway']);
    }
}
