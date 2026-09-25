<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Enums\FormFieldType;
use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;
use Voodflow\Vforms\Support\VisibilityEngine;
use Voodflow\Vforms\Support\VoodbuilderIntegration;

final class FieldTypeAndVisibilityTest extends TestCase
{
    public function test_verify_field_type_supports_data_source(): void
    {
        $this->assertTrue(FormFieldType::Verify->supportsDataSource());
        $this->assertFalse(FormFieldType::Heading->supportsDataSource());
        $this->assertTrue(FormFieldType::Heading->isDisplayOnly());
        $this->assertTrue(FormFieldType::ComparisonList->isDisplayOnly());
        $this->assertArrayHasKey('verify', FormFieldType::options());
        $this->assertArrayHasKey('comparison_list', FormFieldType::options());
        $this->assertArrayHasKey('repeater', FormFieldType::options());
        $this->assertArrayHasKey('calculated', FormFieldType::options());
    }

    public function test_data_source_modes_depend_on_field_type(): void
    {
        $this->assertSame(['options'], array_keys(FormFieldType::Select->dataSourceModes()));
        $this->assertSame(['options', 'search'], array_keys(FormFieldType::Tags->dataSourceModes()));
        $this->assertSame(['lookup'], array_keys(FormFieldType::Verify->dataSourceModes()));
        $this->assertSame(['search', 'lookup'], array_keys(FormFieldType::Search->dataSourceModes()));
        $this->assertSame(['lookup', 'search'], array_keys(FormFieldType::Text->dataSourceModes()));
        $this->assertSame([], FormFieldType::Radio->dataSourceModes());
        $this->assertArrayHasKey('tags', FormFieldType::options());
    }

    public function test_field_type_registry_accepts_custom_types(): void
    {
        $registry = new FieldTypeRegistry;
        $registry->register('matricola', 'Matricola', 'custom', true);
        $this->assertTrue($registry->has('matricola'));
        $this->assertTrue($registry->supportsDataSource('matricola'));
        $this->assertSame(['lookup', 'search'], array_keys($registry->dataSourceModes('matricola')));
        $this->assertSame(['options'], array_keys($registry->dataSourceModes('select')));
        $this->assertSame('Matricola', $registry->options()['matricola']);
    }

    public function test_visibility_when_and_unless(): void
    {
        $engine = new VisibilityEngine;
        $field = [
            'name' => 'detail',
            'visibility' => [
                'mode' => 'when',
                'logic' => 'and',
                'rules' => [
                    ['field' => 'kind', 'operator' => 'eq', 'value' => 'other'],
                ],
            ],
        ];

        $this->assertFalse($engine->isVisible($field, ['kind' => 'basic']));
        $this->assertTrue($engine->isVisible($field, ['kind' => 'other']));

        $field['visibility']['mode'] = 'unless';
        $this->assertTrue($engine->isVisible($field, ['kind' => 'basic']));
        $this->assertFalse($engine->isVisible($field, ['kind' => 'other']));
    }

    public function test_visibility_when_without_rules_is_hidden(): void
    {
        $engine = new VisibilityEngine;
        $field = [
            'name' => 'note',
            'visibility' => [
                'mode' => 'when',
                'logic' => 'or',
                'rules' => [],
            ],
        ];

        $this->assertFalse($engine->isVisible($field, ['nome' => 'Sara']));
    }

    public function test_visibility_contains_empty_name_hides_when_mode(): void
    {
        $engine = new VisibilityEngine;
        $field = [
            'name' => 'student_training_summary',
            'visibility' => [
                'mode' => 'when',
                'logic' => 'or',
                'rules' => [
                    ['field' => 'student_first_name', 'operator' => 'contains', 'value' => 'Sara'],
                ],
            ],
        ];

        $this->assertFalse($engine->isVisible($field, ['student_first_name' => '']));
        $this->assertFalse($engine->isVisible($field, []));
        $this->assertTrue($engine->isVisible($field, ['student_first_name' => 'Sara Rossi']));
    }

    public function test_visibility_editor_uses_rules_repeater_not_json(): void
    {
        $source = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Filament/Resources/FormResource/Schemas/FormFieldEditorSchema.php',
        );

        $this->assertStringContainsString("->statePath('visibility')", $source);
        $this->assertStringContainsString("->key('vformsFieldData')", $source);
        $this->assertStringContainsString("->key('vformsStaticOptions')", $source);
        $this->assertStringContainsString("->key('vformsFieldVisibility')", $source);
        $this->assertStringContainsString("Repeater::make('rules')", $source);
        $this->assertStringContainsString('shouldBubbleToParents: false', $source);
        $this->assertStringContainsString('nestedRepeaterAddAction', $source);
        $this->assertStringContainsString('nestedRepeaterDeleteAction', $source);
        $this->assertStringContainsString('dehydratedWhenHidden()', $source);
        $this->assertStringContainsString('partiallyRender()', $source);
        $this->assertStringContainsString("Select::make('mode')", $source);
        $this->assertStringContainsString("Select::make('field')", $source);
        $this->assertStringContainsString("Select::make('value')", $source);
        $this->assertStringContainsString('visibilityValueOptions', $source);
        $this->assertStringContainsString("Toggle::make('dynamic_enabled')", $source);
        $this->assertStringContainsString("Toggle::make('contains_personal_data')", $source);
        $this->assertStringContainsString("Select::make('personal_data_category')", $source);
        $this->assertStringContainsString("Toggle::make('special_category_data')", $source);
        $this->assertStringContainsString('privacyTab()', $source);
        $this->assertStringContainsString("Repeater::make('options')", $source);
        $this->assertStringContainsString('->defaultItems(0)', $source);
        $this->assertStringContainsString("Repeater::make('fill_map')", $source);
        $this->assertStringContainsString("Select::make('key')", $source);
        $this->assertStringContainsString('fillMapTargetOptions', $source);
        $this->assertStringContainsString('fillMapMetaOptions', $source);
        $this->assertStringContainsString('suggestFillMap', $source);
        $this->assertStringContainsString('dataSourceMatchVisible', $source);
        $this->assertStringContainsString('Grid::make(12)', $source);
        $this->assertStringNotContainsString("KeyValue::make('fill_map')", $source);
        $this->assertStringContainsString('->columnSpanFull()', $source);
        $this->assertStringContainsString("\$set('options', [])", $source);
        $this->assertStringContainsString("->key('vformsFieldDataSource')", $source);
        $this->assertStringContainsString("->key('vformsFillMap')", $source);
        $this->assertStringContainsString("Textarea::make('content')", $source);
        $this->assertStringNotContainsString('dehydrated(false)', $source);
        $this->assertStringNotContainsString('visibility.rules_summary', $source);
        $this->assertStringNotContainsString("Repeater::make('visibility.rules')", $source);
        $this->assertStringNotContainsString('partiallyRenderAfterActionsCalled(false)', $source);
        $this->assertStringNotContainsString('visibleJs($whenUnlessJs)', $source);
        $this->assertStringNotContainsString("->columnSpan(6),\n                            Select::make('data_source_mode')", $source);
    }

    public function test_visibility_raw_training_columns_bypass_pattern(): void
    {
        $engine = new VisibilityEngine;
        $field = [
            'name' => 'continue_anyway',
            'visibility' => [
                'mode' => 'when',
                'logic' => 'or',
                'rules' => [
                    ['field' => 'resolved.student_matricola.meta.training_level', 'operator' => 'lt', 'value' => 1],
                    ['field' => 'resolved.student_matricola.meta.training_expires_at', 'operator' => 'date_before', 'value' => 'today'],
                ],
            ],
        ];

        // Before verify — missing meta must not show the bypass.
        $this->assertFalse($engine->isVisible($field, [], []));

        // After verify with level 0.
        $this->assertTrue($engine->isVisible($field, [], [
            'student_matricola' => ['meta' => ['training_level' => 0, 'training_expires_at' => '2030-01-01']],
        ]));

        // After verify with expired date.
        $this->assertTrue($engine->isVisible($field, [], [
            'student_matricola' => ['meta' => ['training_level' => 4, 'training_expires_at' => '2020-01-01']],
        ]));

        // After verify with valid training — hide again.
        $this->assertFalse($engine->isVisible($field, [], [
            'student_matricola' => ['meta' => ['training_level' => 4, 'training_expires_at' => '2030-01-01']],
        ]));
    }

    public function test_voodbuilder_soft_gate_does_not_throw(): void
    {
        $this->assertIsBool(VoodbuilderIntegration::available());
        $this->assertIsBool(VoodbuilderIntegration::enabled());
    }
}
