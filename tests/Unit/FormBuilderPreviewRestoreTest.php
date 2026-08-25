<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormBuilderPreview;

final class FormBuilderPreviewRestoreTest extends TestCase
{
    public function test_keeps_intentionally_cleared_fill_map_in_preview(): void
    {
        $record = new Form;
        $record->forceFill([
            'id' => '11111111-1111-1111-1111-111111111111',
            'schema' => [
                'fields' => [
                    [
                        'name' => 'student_matricola',
                        'type' => 'verify',
                        'fill_map' => [
                            'student_first_name' => 'first_name',
                            'student_email' => 'email',
                        ],
                    ],
                ],
            ],
        ]);
        $record->exists = true;

        $schema = FormBuilderPreview::restoreFieldConfigFromRecord([
            'fields' => [
                [
                    'name' => 'student_matricola',
                    'type' => 'verify',
                    'fill_map' => [],
                ],
            ],
        ], $record);

        $this->assertSame([], $schema['fields'][0]['fill_map']);
    }

    public function test_restores_fill_map_when_live_key_is_missing(): void
    {
        $record = new Form;
        $record->forceFill([
            'id' => '44444444-4444-4444-4444-444444444444',
            'schema' => [
                'fields' => [
                    [
                        'name' => 'student_matricola',
                        'type' => 'verify',
                        'fill_map' => [
                            'student_first_name' => 'first_name',
                        ],
                    ],
                ],
            ],
        ]);
        $record->exists = true;

        $schema = FormBuilderPreview::restoreFieldConfigFromRecord([
            'fields' => [
                [
                    'name' => 'student_matricola',
                    'type' => 'verify',
                ],
            ],
        ], $record);

        $this->assertSame(
            ['student_first_name' => 'first_name'],
            $schema['fields'][0]['fill_map'],
        );
    }

    public function test_restores_visibility_when_live_state_is_always(): void
    {
        $record = new Form;
        $record->forceFill([
            'id' => '22222222-2222-2222-2222-222222222222',
            'schema' => [
                'fields' => [
                    [
                        'name' => 'labs_student_access',
                        'type' => 'comparison_list',
                        'visibility' => [
                            'mode' => 'when',
                            'logic' => 'and',
                            'rules' => [
                                ['field' => 'labs', 'operator' => 'is_not_empty', 'value' => null],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
        $record->exists = true;

        $schema = FormBuilderPreview::restoreFieldConfigFromRecord([
            'fields' => [
                [
                    'name' => 'labs_student_access',
                    'type' => 'comparison_list',
                    'visibility' => ['mode' => 'always', 'logic' => 'and', 'rules' => []],
                ],
            ],
        ], $record);

        $this->assertSame('when', $schema['fields'][0]['visibility']['mode']);
        $this->assertSame('labs', $schema['fields'][0]['visibility']['rules'][0]['field']);
    }

    public function test_restores_fill_map_when_live_state_is_empty_repeater(): void
    {
        $record = new Form;
        $record->forceFill([
            'id' => '33333333-3333-3333-3333-333333333333',
            'schema' => [
                'fields' => [
                    [
                        'name' => 'student_matricola',
                        'type' => 'verify',
                        'fill_map' => [
                            'student_first_name' => 'first_name',
                        ],
                    ],
                ],
            ],
        ]);
        $record->exists = true;

        $schema = FormBuilderPreview::restoreFieldConfigFromRecord([
            'fields' => [
                [
                    'name' => 'student_matricola',
                    'type' => 'verify',
                    'fill_map' => [
                        'uuid-empty' => ['key' => '', 'value' => ''],
                    ],
                ],
            ],
        ], $record);

        $this->assertSame(
            ['student_first_name' => 'first_name'],
            $schema['fields'][0]['fill_map'],
        );
    }
}
