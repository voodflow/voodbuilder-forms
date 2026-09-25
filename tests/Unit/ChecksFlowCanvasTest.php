<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Support\ChecksFlowCanvas;
use Voodflow\Vforms\Support\ChecksFlowSync;
use Voodflow\Vforms\Support\RuntimeSecurity;

final class ChecksFlowCanvasTest extends TestCase
{
    public function test_empty_canvas_normalize(): void
    {
        $canvas = ChecksFlowCanvas::normalize(null);
        $this->assertSame(1, $canvas['version']);
        $this->assertSame([], $canvas['nodes']);
        $this->assertSame([], $canvas['edges']);
    }

    public function test_put_into_schema_preserves_meta_key(): void
    {
        $schema = ChecksFlowCanvas::putIntoSchema(['fields' => [], 'rules' => []], [
            'version' => 1,
            'nodes' => [
                ['id' => 'trig1', 'type' => 'trigger', 'position' => ['x' => 0, 'y' => 0], 'data' => []],
            ],
            'edges' => [],
        ]);

        $this->assertArrayHasKey('meta', $schema);
        $this->assertArrayHasKey('checks_flow', $schema['meta']);
        $this->assertCount(1, $schema['meta']['checks_flow']['nodes']);
    }

    public function test_simple_if_false_outcome_syncs_to_rules(): void
    {
        $canvas = [
            'version' => 1,
            'nodes' => [
                [
                    'id' => 'trig1',
                    'type' => 'trigger',
                    'position' => ['x' => 0, 'y' => 0],
                    'data' => ['when' => 'on_change', 'trigger_fields' => ['email']],
                ],
                [
                    'id' => 'if1',
                    'type' => 'if',
                    'position' => ['x' => 200, 'y' => 0],
                    'data' => [
                        'label' => 'Email present',
                        'conditions' => [
                            ['column' => 'email', 'operator' => 'is_not_empty', 'value' => '', 'logic' => 'AND'],
                        ],
                    ],
                ],
                [
                    'id' => 'out1',
                    'type' => 'outcome',
                    'position' => ['x' => 500, 'y' => 80],
                    'data' => ['on_fail' => 'block', 'message' => 'Email required'],
                ],
            ],
            'edges' => [
                ['id' => 'e1', 'source' => 'trig1', 'target' => 'if1'],
                ['id' => 'e2', 'source' => 'if1', 'sourceHandle' => 'false', 'target' => 'out1'],
            ],
        ];

        $schema = ChecksFlowSync::mergeIntoSchema([
            'rules' => [
                [
                    'id' => 'manual_keep',
                    'name' => 'Manual',
                    'conditions' => ['operator' => 'and', 'rules' => []],
                    'actions' => [['type' => 'block']],
                ],
                [
                    'id' => 'flow_old',
                    'name' => 'Old flow',
                    'conditions' => ['operator' => 'and', 'rules' => []],
                    'actions' => [['type' => 'block']],
                ],
            ],
        ], $canvas);

        $ids = array_column($schema['rules'], 'id');
        $this->assertContains('manual_keep', $ids);
        $this->assertNotContains('flow_old', $ids);
        $this->assertArrayNotHasKey('checks', $schema);

        $flow = null;
        foreach ($schema['rules'] as $rule) {
            if (str_starts_with((string) ($rule['id'] ?? ''), 'flow_')) {
                $flow = $rule;

                break;
            }
        }

        $this->assertNotNull($flow);
        $this->assertContains('on_change', $flow['evaluate_on']);
        $this->assertSame('block', $flow['actions'][0]['type']);
        $this->assertSame('{{fields.email}}', $flow['conditions']['rules'][0]['field']);
        $this->assertSame('is_not_empty', $flow['conditions']['rules'][0]['operator']);
        $this->assertArrayHasKey('checks_flow', $schema['meta']);
    }

    public function test_mutate_schema_before_save_strips_field_nodes_from_checks_flow(): void
    {
        $payload = [
            'schema' => [
                'fields' => [
                    ['name' => 'email', 'type' => 'email', 'label' => 'Email'],
                ],
                'rules' => [],
                'meta' => [
                    'checks_flow' => [
                        'version' => 1,
                        'nodes' => [
                            ['id' => 'field_email', 'type' => 'field', 'position' => ['x' => 1, 'y' => 2], 'data' => ['name' => 'email']],
                            [
                                'id' => 'trig1',
                                'type' => 'trigger',
                                'position' => ['x' => 0, 'y' => 0],
                                'data' => ['when' => 'on_change', 'trigger_fields' => ['email']],
                            ],
                        ],
                        'edges' => [],
                    ],
                ],
                'settings' => [],
            ],
        ];

        $saved = FormResource::mutateSchemaBeforeSave($payload);
        $this->assertArrayHasKey('rules', $saved['schema']);
        $this->assertArrayNotHasKey('checks', $saved['schema']);
    }

    public function test_public_schema_strips_meta(): void
    {
        $public = RuntimeSecurity::publicSchema([
            'fields' => [],
            'rules' => [],
            'settings' => [],
            'meta' => [
                'checks_flow' => ['nodes' => [['id' => 'x']]],
            ],
        ]);

        $this->assertArrayNotHasKey('meta', $public);
    }

    public function test_field_summaries_from_schema(): void
    {
        $fields = ChecksFlowCanvas::fieldSummaries([
            'fields' => [
                ['name' => 'email', 'label' => 'E-mail', 'type' => 'email'],
                ['name' => '', 'label' => 'skip'],
            ],
        ]);

        $this->assertCount(1, $fields);
        $this->assertSame('email', $fields[0]['name']);
        $this->assertSame('E-mail', $fields[0]['label']);
    }

    public function test_rules_editor_present_without_reactflow_tab(): void
    {
        $src = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Filament/Resources/FormResource.php');
        $this->assertStringContainsString('FormChecksEditorSchema::components()', $src);
        $this->assertStringNotContainsString('FormChecksFlowEditorSchema::components()', $src);
    }

    public function test_dist_bundle_exists_and_has_mount(): void
    {
        $js = dirname(__DIR__, 2) . '/resources/dist/checks-flow.js';
        $this->assertFileExists($js);
        $this->assertStringContainsString('mountVformsChecksFlow', (string) file_get_contents($js));
        $this->assertFileExists(dirname(__DIR__, 2) . '/resources/dist/checks-flow.css');
    }
}
