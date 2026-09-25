<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FieldValueOptions;

final class FieldValueOptionsTest extends TestCase
{
    public function test_static_options_are_labeled(): void
    {
        $options = FieldValueOptions::labeled([
            'name' => 'full_name',
            'options' => [
                ['value' => 'pino', 'label' => 'Pino'],
                'solo',
            ],
        ]);

        $this->assertSame([
            'pino' => 'Pino',
            'solo' => 'solo',
        ], $options);
    }

    public function test_static_search_filters_and_allows_custom(): void
    {
        $options = FieldValueOptions::labeled([
            'name' => 'kind',
            'options' => [
                ['value' => 'alpha', 'label' => 'Alpha'],
                ['value' => 'beta', 'label' => 'Beta'],
            ],
        ], search: 'alp');

        $this->assertArrayHasKey('alpha', $options);
        $this->assertArrayNotHasKey('beta', $options);
        $this->assertSame('alp', $options['alp']);
    }

    public function test_data_source_rows_via_resolver(): void
    {
        $called = false;
        $resolver = function (array $field, array $params) use (&$called): array {
            $called = true;
            $this->assertSame('dummy-quotes', $field['data_source']);
            $this->assertSame('', $params['query']);
            $this->assertSame(FieldValueOptions::DEFAULT_LIMIT, $params['limit']);

            return [
                ['value' => 1, 'label' => 'Life is short', 'meta' => []],
                ['value' => 2, 'label' => 'Keep going', 'meta' => []],
            ];
        };

        $options = FieldValueOptions::labeled([
            'name' => 'quote',
            'data_source' => 'dummy-quotes',
            'data_source_mode' => 'options',
        ], resolver: $resolver);

        $this->assertTrue($called);
        $this->assertSame([
            '1' => 'Life is short',
            '2' => 'Keep going',
        ], $options);
    }

    public function test_data_source_search_passes_query_to_resolver(): void
    {
        $resolver = function (array $field, array $params): array {
            $this->assertSame('inspire', $params['query']);

            return [
                ['value' => 'q-9', 'label' => 'Inspired quote', 'meta' => []],
            ];
        };

        $options = FieldValueOptions::forReferencedField(
            [
                ['name' => 'other', 'options' => [['value' => 'x', 'label' => 'X']]],
                [
                    'name' => 'quote',
                    'data_source' => 'dummy-quotes',
                    'data_source_mode' => 'search',
                ],
            ],
            'quote',
            search: 'inspire',
            resolver: $resolver,
        );

        $this->assertSame('Inspired quote', $options['q-9']);
        $this->assertSame('inspire', $options['inspire']);
    }

    public function test_keeps_current_value_when_missing_from_source(): void
    {
        $options = FieldValueOptions::labeled([
            'name' => 'quote',
            'data_source' => 'dummy-quotes',
        ], current: 'legacy-id', resolver: static fn (): array => [
            ['value' => 'a', 'label' => 'A', 'meta' => []],
        ]);

        $this->assertSame('legacy-id', $options['legacy-id']);
        $this->assertSame('A', $options['a']);
    }

    public function test_resolver_failure_still_keeps_current(): void
    {
        $options = FieldValueOptions::labeled([
            'name' => 'quote',
            'data_source' => 'broken',
        ], current: 'kept', resolver: static function (): array {
            throw new \RuntimeException('network down');
        });

        $this->assertSame(['kept' => 'kept'], $options);
    }

    public function test_visibility_editor_uses_field_value_options(): void
    {
        $source = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Filament/Resources/FormResource/Schemas/FormFieldEditorSchema.php',
        );

        $this->assertStringContainsString('FieldValueOptions::forReferencedField', $source);
        $this->assertStringContainsString('visibilityValueOptions($get, null, $search)', $source);
    }
}
