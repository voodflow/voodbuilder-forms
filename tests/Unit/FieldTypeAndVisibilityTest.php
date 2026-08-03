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
    }

    public function test_data_source_modes_depend_on_field_type(): void
    {
        $this->assertSame(['options'], array_keys(FormFieldType::Select->dataSourceModes()));
        $this->assertSame(['options'], array_keys(FormFieldType::Tags->dataSourceModes()));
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

    public function test_voodbuilder_soft_gate_does_not_throw(): void
    {
        $this->assertIsBool(VoodbuilderIntegration::available());
        $this->assertIsBool(VoodbuilderIntegration::enabled());
    }
}
