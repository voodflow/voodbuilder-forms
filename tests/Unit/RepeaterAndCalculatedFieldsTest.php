<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\CalculatedFieldEngine;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\RepeaterFieldSupport;
use Voodflow\Vforms\Support\RuntimeSecurity;

final class RepeaterAndCalculatedFieldsTest extends TestCase
{
    public function test_runtime_security_accepts_repeater_row_payloads(): void
    {
        $out = RuntimeSecurity::sanitizeInput([
            'guests' => [
                ['name' => 'Mario', 'email' => 'm@example.com'],
                ['name' => 'Luigi', 'email' => 'l@example.com'],
            ],
        ]);

        $this->assertSame([
            ['name' => 'Mario', 'email' => 'm@example.com'],
            ['name' => 'Luigi', 'email' => 'l@example.com'],
        ], $out['guests']);
    }

    public function test_repeater_validation_rules_include_subfields(): void
    {
        $field = array_replace(FormSchemaDefaults::field('team', 'repeater'), [
            'required' => true,
            'min_rows' => 1,
            'subfields' => [
                ['name' => 'email', 'type' => 'email', 'required' => true],
            ],
        ]);

        $rules = RepeaterFieldSupport::validationRules($field, 'team');

        $this->assertContains('required', $rules['team']);
        $this->assertContains('array', $rules['team.*']);
        $this->assertContains('email', $rules['team.*.email']);
    }

    public function test_repeater_csv_flattening(): void
    {
        $field = FormSchemaDefaults::field('guests', 'repeater');
        $field['subfields'] = [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text'],
            ['name' => 'diet', 'label' => 'Diet', 'type' => 'select'],
        ];

        $flat = RepeaterFieldSupport::flattenForCsv([
            ['name' => 'Anna', 'diet' => 'vegan'],
            ['name' => 'Bob', 'diet' => 'none'],
        ], $field);

        $this->assertStringContainsString('#1', $flat);
        $this->assertStringContainsString('Name=Anna', $flat);
        $this->assertStringContainsString('|', $flat);
    }

    public function test_calculated_engine_evaluates_arithmetic_and_sum(): void
    {
        $ctx = ['fields' => ['qty' => '3', 'price' => '10']];

        $this->assertSame('30', CalculatedFieldEngine::evaluate('{{fields.qty}} * {{fields.price}}', $ctx));
        $this->assertSame('15', CalculatedFieldEngine::evaluate('sum({{fields.qty}}, {{fields.price}}, 2)', $ctx));
    }

    public function test_calculated_engine_applies_to_payload_in_schema_order(): void
    {
        $fields = [
            array_replace(FormSchemaDefaults::field('a', 'number'), ['default' => '2']),
            array_replace(FormSchemaDefaults::field('total', 'calculated'), [
                'formula' => '{{fields.a}} * 5',
            ]),
        ];

        $payload = CalculatedFieldEngine::applyToPayload($fields, ['a' => '4'], []);

        $this->assertSame('20', $payload['total']);
    }
}
