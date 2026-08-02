<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\VoodbuilderForms\Enums\FormFieldType;
use Voodflow\VoodbuilderForms\Support\Fields\FieldTypeRegistry;
use Voodflow\VoodbuilderForms\Support\VisibilityEngine;
use Voodflow\VoodbuilderForms\Support\VoodbuilderIntegration;

final class FieldTypeAndVisibilityTest extends TestCase
{
    public function test_verify_field_type_supports_data_source(): void
    {
        $this->assertTrue(FormFieldType::Verify->supportsDataSource());
        $this->assertFalse(FormFieldType::Heading->supportsDataSource());
        $this->assertTrue(FormFieldType::Heading->isDisplayOnly());
        $this->assertArrayHasKey('verify', FormFieldType::options());
    }

    public function test_field_type_registry_accepts_custom_types(): void
    {
        $registry = new FieldTypeRegistry;
        $registry->register('matricola', 'Matricola', 'custom', true);
        $this->assertTrue($registry->has('matricola'));
        $this->assertTrue($registry->supportsDataSource('matricola'));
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
