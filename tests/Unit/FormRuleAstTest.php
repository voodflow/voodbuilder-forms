<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\CheckEngine;
use Voodflow\Vforms\Support\ChecksFlowFromChecks;
use Voodflow\Vforms\Support\ChecksFlowSync;
use Voodflow\Vforms\Support\FormGatePresets;
use Voodflow\Vforms\Support\FormRuleAst;
use Voodflow\Vforms\Support\FormRulePreview;

final class FormRuleAstTest extends TestCase
{
    public function test_infer_trigger_fields_from_tokens(): void
    {
        $rule = FormRuleAst::normalizeRule([
            'id' => 'r1',
            'name' => 'R1',
            'conditions' => [
                'operator' => 'and',
                'rules' => [
                    ['field' => '{{resolved.student_matricola.meta.training_level}}', 'operator' => 'lt', 'value' => 1],
                    ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
                ],
            ],
            'actions' => [['type' => 'block']],
        ]);

        $this->assertSame(['student_matricola', 'continue_anyway'], FormRuleAst::inferTriggerFields($rule));
    }

    public function test_infer_trigger_fields_includes_value_tokens(): void
    {
        $this->assertSame(['student_matricola', 'labs', 'continue_anyway'], FormRuleAst::inferTriggerFields([
            'conditions' => [
                'rules' => [
                    [
                        'field' => '{{resolved.student_matricola.meta.training_level}}',
                        'operator' => 'not_gte_all',
                        'value' => '{{resolved.labs.meta.required_level}}',
                    ],
                    ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
                ],
            ],
        ]));
    }

    public function test_else_actions_normalize_and_summary(): void
    {
        $rule = FormRuleAst::normalizeRule([
            'id' => 'r1',
            'name' => 'With else',
            'conditions' => [
                'operator' => 'and',
                'rules' => [
                    ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
                ],
            ],
            'actions' => [['type' => 'block', 'message' => 'Blocked']],
            'else_actions' => [['type' => 'warn', 'message' => 'Ok path']],
        ]);

        $this->assertNotNull($rule);
        $this->assertTrue(FormRuleAst::hasElse($rule));
        $this->assertSame('warn', FormRuleAst::elseActionSeverity($rule ?? []));
        $summary = FormRuleAst::liveSummary($rule ?? [], ['continue_anyway' => 'Continue']);
        $this->assertStringContainsString('Else', $summary);
        $this->assertStringContainsString('warn', strtolower($summary));
    }

    public function test_engine_applies_else_when_if_does_not_match(): void
    {
        $engine = new CheckEngine;
        $result = $engine->evaluateRuleAst([
            'id' => 'r1',
            'conditions' => [
                'operator' => 'and',
                'rules' => [
                    ['field' => '{{fields.level}}', 'operator' => 'lt', 'value' => 1],
                ],
            ],
            'actions' => [['type' => 'block', 'message' => 'Low']],
            'else_actions' => [['type' => 'warn', 'message' => 'High enough']],
        ], [
            'fields' => ['level' => 2],
            'payload' => ['level' => 2],
            'resolved' => [],
            'meta' => [],
        ]);

        $this->assertFalse($result['matched']);
        $this->assertSame('else', $result['branch']);
        $this->assertSame('warn', $result['severity']);
        $this->assertSame('High enough', $result['message']);
        $this->assertTrue($result['passed']);
    }

    public function test_normalize_collapses_legacy_then_actions(): void
    {
        $rule = FormRuleAst::normalizeRule([
            'id' => 'r1',
            'name' => 'R1',
            'actions' => [
                ['type' => 'block'],
                ['type' => 'show_message', 'message' => 'Nope'],
                ['type' => 'warn'],
            ],
        ]);

        $this->assertNotNull($rule);
        $this->assertCount(1, $rule['actions']);
        $this->assertSame('warn', $rule['actions'][0]['type']);
        $this->assertSame('Nope', $rule['actions'][0]['message']);
        $this->assertSame('Nope', FormRuleAst::actionMessage($rule));
    }

    public function test_normalize_keeps_trigger_workflow_action(): void
    {
        $rule = FormRuleAst::normalizeRule([
            'id' => 'r_wf',
            'name' => 'WF',
            'actions' => [
                ['type' => 'trigger_workflow', 'workflow_id' => '42', 'message' => 'Go'],
            ],
        ]);

        $this->assertNotNull($rule);
        $this->assertCount(1, $rule['actions']);
        $this->assertSame('trigger_workflow', $rule['actions'][0]['type']);
        $this->assertSame('42', $rule['actions'][0]['workflow_id']);
        $this->assertSame('pass', FormRuleAst::actionSeverity($rule));
        $this->assertSame('42', FormRuleAst::workflowIdFromRule($rule));
    }

    public function test_live_summary_english_default(): void
    {
        $summary = FormRuleAst::liveSummary([
            'id' => 'r1',
            'name' => 'Base',
            'conditions' => [
                'operator' => 'and',
                'rules' => [
                    ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
                ],
            ],
            'actions' => [
                ['type' => 'block'],
                ['type' => 'show_message', 'message' => 'Nope'],
            ],
        ], ['continue_anyway' => 'Continue anyway', '{{fields.continue_anyway}}' => 'Continue anyway']);

        $this->assertStringContainsString('If', $summary);
        $this->assertStringContainsString('block', strtolower($summary));
    }

    public function test_live_summary_keeps_meta_on_field_label(): void
    {
        $summary = FormRuleAst::liveSummary([
            'id' => 'r1',
            'name' => 'Base',
            'conditions' => [
                'operator' => 'and',
                'rules' => [
                    ['field' => '{{resolved.student_matricola.meta.training_level}}', 'operator' => 'lt', 'value' => 1],
                    ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
                ],
            ],
            'actions' => [
                ['type' => 'block'],
                ['type' => 'show_message', 'message' => 'Nope'],
            ],
        ], [
            'student_matricola' => 'Studente',
            'continue_anyway' => 'Continua comunque',
            '{{fields.continue_anyway}}' => 'Continua comunque',
        ]);

        $this->assertStringContainsString('Studente · Training Level', $summary);
        $this->assertStringNotContainsString('Matricola studente', $summary);
        $this->assertStringContainsString('Continua comunque', $summary);
        $this->assertStringContainsString('1', $summary);
    }

    public function test_operand_label_uses_full_token_map_when_present(): void
    {
        $this->assertSame(
            'Studente · Training Level',
            FormRuleAst::operandLabel(
                '{{resolved.student_matricola.meta.training_level}}',
                [
                    '{{resolved.student_matricola.meta.training_level}}' => 'Studente · Training Level',
                    'student_matricola' => 'Studente',
                ],
            ),
        );
    }

    public function test_preset_builds_ast_not_legacy_checks(): void
    {
        $rule = FormGatePresets::buildRule('must_be_true', [
            'id' => 'training_ok',
            'name' => 'Training',
            'left' => 'resolved.student.meta.training_valid',
            'bypass_field' => 'continue_anyway',
            'message' => 'Blocked',
        ]);

        $this->assertArrayHasKey('conditions', $rule);
        $this->assertArrayHasKey('actions', $rule);
        $this->assertSame('and', $rule['conditions']['operator']);
        $this->assertSame('is_false', $rule['conditions']['rules'][0]['operator']);
        $this->assertContains('on_submit', $rule['evaluate_on']);
    }

    public function test_engine_blocks_when_if_matches(): void
    {
        $engine = new CheckEngine;
        $result = $engine->evaluateRuleAst([
            'id' => 'r1',
            'conditions' => [
                'operator' => 'and',
                'rules' => [
                    ['field' => '{{fields.level}}', 'operator' => 'lt', 'value' => 1],
                ],
            ],
            'actions' => [
                ['type' => 'block'],
                ['type' => 'show_message', 'message' => 'Low'],
            ],
        ], [
            'fields' => ['level' => 0],
            'payload' => ['level' => 0],
            'resolved' => [],
            'meta' => [],
        ]);

        $this->assertTrue($result['matched']);
        $this->assertFalse($result['passed']);
        $this->assertSame('Low', $result['message']);
    }

    public function test_preview_evaluate_uses_resolved_meta(): void
    {
        $rule = FormRuleAst::normalizeRule([
            'id' => 'base',
            'name' => 'Base',
            'conditions' => [
                'operator' => 'and',
                'rules' => [
                    ['field' => '{{resolved.student_matricola.meta.training_level}}', 'operator' => 'lt', 'value' => 1],
                    ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
                ],
            ],
            'actions' => [
                ['type' => 'block'],
                ['type' => 'show_message', 'message' => 'Blocked'],
            ],
        ]);

        $blocked = FormRulePreview::evaluate(
            $rule ?? [],
            ['continue_anyway' => false],
            ['student_matricola' => ['meta' => ['training_level' => 0]]],
        );
        $this->assertTrue($blocked['matched']);

        $ok = FormRulePreview::evaluate(
            $rule ?? [],
            ['continue_anyway' => true],
            ['student_matricola' => ['meta' => ['training_level' => 0]]],
        );
        $this->assertFalse($ok['matched']);
    }

    public function test_preview_html_does_not_emit_blade_tokens(): void
    {
        $rule = FormRuleAst::normalizeRule([
            'id' => 'base',
            'name' => 'Base',
            'enabled' => true,
            'conditions' => [
                'operator' => 'and',
                'rules' => [
                    ['field' => '{{resolved.student_matricola.meta.training_level}}', 'operator' => 'lt', 'value' => 1],
                    ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
                ],
            ],
            'actions' => [
                ['type' => 'block'],
                ['type' => 'show_message', 'message' => 'Blocked'],
            ],
            'evaluate_on' => ['on_change', 'on_submit'],
        ]);

        $html = (string) FormRulePreview::sidebarHtml(
            $rule ?? [],
            [
                'student_matricola' => 'Studente',
                'continue_anyway' => 'Continua comunque',
            ],
            [
                ['name' => 'student_matricola', 'label' => 'Studente', 'type' => 'text'],
                ['name' => 'continue_anyway', 'label' => 'Continua comunque', 'type' => 'checkbox'],
            ],
            'lw-test',
        );

        $this->assertStringNotContainsString('{{', $html);
        $this->assertStringNotContainsString('Prova regola', $html);
        $this->assertStringNotContainsString('Test rule', $html);
        $this->assertStringContainsString('@input="run()"', $html);
        $this->assertStringContainsString('vforms-rp-input', $html);
        $this->assertStringNotContainsString('border-black', $html);
        $this->assertStringNotContainsString('bg-sky-50', $html);
        $this->assertStringNotContainsString('fi-input-wrp', $html);

        $this->assertSame(1, preg_match("/vformsRulePreview\('([A-Za-z0-9+\/=]+)'\)/", $html, $matches));
        $bin = base64_decode($matches[1], true);
        $this->assertNotFalse($bin);
        $cfg = json_decode($bin, true);
        $this->assertIsArray($cfg);
        $this->assertSame('lw-test', $cfg['livewireId']);
        $this->assertNotEmpty($cfg['slots']);
        $this->assertSame('resolved.student_matricola.meta.training_level', $cfg['slots'][0]['id']);
        $this->assertStringContainsString('·', (string) ($cfg['slots'][0]['label'] ?? ''));
    }

    public function test_rule_editor_uses_tailwind_studio_view(): void
    {
        $schema = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Filament/Resources/FormResource/Schemas/FormChecksEditorSchema.php',
        );
        $view = (string) file_get_contents(
            dirname(__DIR__, 2) . '/resources/views/filament/rules-studio.blade.php',
        );

        $this->assertStringContainsString('rules_studio', $schema);
        $this->assertStringContainsString('FormRulesStudio::viewData', $schema);
        $this->assertStringContainsString('vforms::filament.rules-studio', $schema);
        $this->assertStringNotContainsString("Repeater::make('schema.rules')", $schema);
        $this->assertStringContainsString('vformsRulesStudio(@js($cfg))', $view);
        $this->assertStringContainsString('vrs-badge-if', $view);
        $this->assertStringContainsString('vrs-condition', $view);
        $this->assertStringContainsString('--vrs-border', $view);
        $this->assertStringContainsString('vrs-action--then', $view);
        $this->assertStringContainsString('border-color: rgb(229 231 235) !important', $view);
        $this->assertStringContainsString('data-vforms-rules-studio="0.0.10"', $view);
        $this->assertStringContainsString('.vrs .vrs-condition', $view);
        $this->assertStringContainsString('padding: 0.875rem !important', $view);
        $this->assertStringContainsString('gap: 2.5rem !important', $view);
        $this->assertStringNotContainsString('border-black', $view);
        $this->assertStringNotContainsString('border-gray-900', $view);
        $this->assertStringNotContainsString('ring-black', $view);
        $this->assertStringNotContainsString('#111827', $view);
        $this->assertStringContainsString('TextDecoder', $view);
        $this->assertStringContainsString('addElse', $view);
        $this->assertStringContainsString('removeElse', $view);
        $this->assertStringContainsString('trigger_workflow', $view);
        $this->assertStringContainsString('workflowOptions', $view);
        $this->assertStringContainsString('vrs-select', $view);
        $this->assertStringContainsString('operatorGroups', $view);
        $this->assertStringContainsString('withinUpcoming', $view);
        $this->assertStringContainsString('duplicateRule', $view);
        $this->assertStringContainsString('requestDeleteRule', $view);
        $this->assertStringContainsString('confirmDeleteRule', $view);
        $this->assertStringContainsString('persistNow', $view);
        $this->assertStringContainsString('$set', $view);
        $this->assertStringContainsString('$set(this.statePath, payload, false)', $view);
        $this->assertStringContainsString('get rule()', $view);
        $this->assertStringContainsString('checklist', $view);
        $this->assertStringContainsString('rendered_effect', $view);
        $this->assertStringContainsString('vrs-banner--ok', $view);
    }

    public function test_field_editor_omits_when_this_changes_tab(): void
    {
        $schema = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Filament/Resources/FormResource/Schemas/FormFieldEditorSchema.php',
        );

        $this->assertStringNotContainsString('self::gatesTab()', $schema);
        $this->assertStringNotContainsString('vformsFieldGate', $schema);
        $this->assertStringNotContainsString("statePath('gate')", $schema);
    }

    public function test_field_gate_merge_skips_when_left_empty(): void
    {
        $schema = [
            'fields' => [
                [
                    'name' => 'student',
                    'type' => 'verify',
                    'gate' => [
                        'enabled' => true,
                        'preset' => 'must_be_true',
                        'left' => '',
                    ],
                ],
            ],
            'rules' => [],
        ];

        $out = FormGatePresets::mergeFieldGatesIntoSchema($schema);
        $this->assertSame([], $out['rules'] ?? []);
    }

    public function test_badges_include_on_step(): void
    {
        $html = (string) FormRulePreview::badgesHtml([
            'id' => 'r1',
            'name' => 'R1',
            'enabled' => true,
            'evaluate_on' => ['on_change', 'on_submit', 'on_step'],
            'conditions' => ['operator' => 'and', 'rules' => []],
            'actions' => [['type' => 'block']],
        ]);

        $this->assertTrue(
            str_contains($html, 'On step advance') || str_contains($html, 'Al cambio step'),
            'Expected on_step badge in: ' . $html,
        );
    }

    public function test_canvas_from_rules_and_sync_roundtrip(): void
    {
        $schema = [
            'rules' => [
                FormRuleAst::normalizeRule([
                    'id' => 'student_ok',
                    'name' => 'Student OK',
                    'conditions' => [
                        'operator' => 'and',
                        'rules' => [
                            ['field' => '{{resolved.student_matricola.meta.training_valid}}', 'operator' => 'is_false'],
                            ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
                        ],
                    ],
                    'actions' => [
                        ['type' => 'block'],
                        ['type' => 'show_message', 'message' => 'No'],
                    ],
                    'evaluate_on' => ['on_change', 'on_submit'],
                ]),
            ],
        ];

        $canvas = ChecksFlowFromChecks::build($schema);
        $types = array_column($canvas['nodes'], 'type');
        $this->assertNotContains('field', $types);
        $this->assertContains('trigger', $types);

        $merged = ChecksFlowSync::mergeIntoSchema([
            'rules' => [
                ['id' => 'other', 'name' => 'Other', 'conditions' => ['operator' => 'and', 'rules' => []], 'actions' => [['type' => 'block']]],
            ],
        ], $canvas);

        $ids = array_column($merged['rules'], 'id');
        $this->assertContains('student_ok', $ids);
        $this->assertContains('other', $ids);
        $this->assertArrayNotHasKey('checks', $merged);
    }

    public function test_field_gate_merge_writes_rules(): void
    {
        $schema = [
            'fields' => [
                [
                    'name' => 'email',
                    'type' => 'verify',
                    'label' => 'Email',
                    'gate' => [
                        'enabled' => true,
                        'preset' => 'must_be_true',
                        'left' => '{{resolved.email.meta.active}}',
                        'on_fail' => 'block',
                        'message' => 'Inactive',
                    ],
                ],
            ],
            'rules' => [
                ['id' => 'keep_me', 'name' => 'Keep', 'conditions' => ['operator' => 'and', 'rules' => []], 'actions' => [['type' => 'block']]],
            ],
        ];

        $out = FormGatePresets::mergeFieldGatesIntoSchema($schema);
        $ids = array_column($out['rules'], 'id');
        $this->assertContains('keep_me', $ids);
        $this->assertContains('field_gate_email', $ids);
        $this->assertArrayNotHasKey('checks', $out);
    }
}
