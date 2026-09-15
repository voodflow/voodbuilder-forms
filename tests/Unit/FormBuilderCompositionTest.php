<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormBuilderComposition;
use Voodflow\Vforms\Support\FormComposableArchitecture;

final class FormBuilderCompositionTest extends TestCase
{
    public function test_nest_and_flatten_sections_round_trip(): void
    {
        $schema = [
            'settings' => [
                'navigation' => FormComposableArchitecture::NAV_STEPS,
            ],
            'steps' => [
                ['id' => 'about', 'label' => 'About you', 'description' => 'Basics'],
                ['id' => 'details', 'label' => 'Details', 'description' => ''],
            ],
            'fields' => [
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'step' => 'about'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea', 'step' => 'details'],
            ],
        ];

        $nested = FormBuilderComposition::nestForAdmin($schema);

        $this->assertCount(2, $nested['builder_sections']);
        $this->assertSame('about', $nested['builder_sections'][0]['id']);
        $this->assertCount(1, $nested['builder_sections'][0]['fields']);
        $this->assertArrayNotHasKey('step', $nested['builder_sections'][0]['fields'][0]);
        $this->assertSame([], $nested['builder_fields']);

        $flat = FormBuilderComposition::flattenFromAdmin($nested);

        $this->assertArrayNotHasKey('builder_sections', $flat);
        $this->assertArrayNotHasKey('builder_fields', $flat);
        $this->assertSame('about', $flat['steps'][0]['id']);
        $this->assertSame('about', $flat['fields'][0]['step']);
        $this->assertSame('details', $flat['fields'][1]['step']);
        $this->assertSame('email', $flat['fields'][0]['name']);
        $this->assertSame('notes', $flat['fields'][1]['name']);
    }

    public function test_nest_flat_fields_when_navigation_none(): void
    {
        $schema = [
            'settings' => [
                'navigation' => FormComposableArchitecture::NAV_NONE,
            ],
            'steps' => [
                ['id' => 'ignored', 'label' => 'Ignored'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'step' => 'ignored'],
            ],
        ];

        $nested = FormBuilderComposition::nestForAdmin($schema);

        $this->assertSame([], $nested['builder_sections']);
        $this->assertCount(1, $nested['builder_fields']);
        $this->assertArrayNotHasKey('step', $nested['builder_fields'][0]);

        $flat = FormBuilderComposition::flattenFromAdmin($nested);

        $this->assertSame([], $flat['steps']);
        $this->assertSame('name', $flat['fields'][0]['name']);
        $this->assertArrayNotHasKey('step', $flat['fields'][0]);
    }

    public function test_flatten_preserves_programmatic_flat_schema_without_builder_keys(): void
    {
        $schema = [
            'settings' => [
                'navigation' => FormComposableArchitecture::NAV_STEPS,
            ],
            'steps' => [
                ['id' => 'one', 'label' => 'One', 'description' => ''],
            ],
            'fields' => [
                ['name' => 'a', 'label' => 'A', 'type' => 'text', 'step' => 'one'],
            ],
        ];

        $flat = FormBuilderComposition::flattenFromAdmin($schema);

        $this->assertSame('one', $flat['steps'][0]['id']);
        $this->assertSame('a', $flat['fields'][0]['name']);
    }

    public function test_collect_fields_from_builder_sections(): void
    {
        $fields = FormBuilderComposition::collectFields([
            'builder_sections' => [
                [
                    'id' => 's1',
                    'fields' => [
                        ['name' => 'x', 'type' => 'text'],
                    ],
                ],
            ],
        ]);

        $this->assertSame('x', $fields[0]['name']);
    }

    public function test_nest_converts_assoc_fill_map_to_repeater_rows(): void
    {
        $schema = [
            'settings' => [
                'navigation' => FormComposableArchitecture::NAV_NONE,
            ],
            'fields' => [
                [
                    'name' => 'product_id',
                    'type' => 'verify',
                    'fill_map' => [
                        'product_title' => 'title',
                        'product_price' => 'price',
                    ],
                ],
            ],
        ];

        $nested = FormBuilderComposition::nestForAdmin($schema);

        $this->assertSame(
            [
                ['key' => 'product_title', 'value' => 'title'],
                ['key' => 'product_price', 'value' => 'price'],
            ],
            $nested['builder_fields'][0]['fill_map'],
        );

        $flat = FormBuilderComposition::flattenFromAdmin($nested);

        $this->assertSame(
            [
                'product_title' => 'title',
                'product_price' => 'price',
            ],
            $flat['fields'][0]['fill_map'],
        );
    }

    public function test_nest_sections_converts_assoc_fill_map(): void
    {
        $schema = [
            'settings' => [
                'navigation' => FormComposableArchitecture::NAV_STEPS,
            ],
            'steps' => [
                ['id' => 'one', 'label' => 'One'],
            ],
            'fields' => [
                [
                    'name' => 'sku',
                    'type' => 'verify',
                    'step' => 'one',
                    'fill_map' => [
                        'title' => 'title',
                    ],
                ],
            ],
        ];

        $nested = FormBuilderComposition::nestForAdmin($schema);

        $this->assertSame(
            [
                ['key' => 'title', 'value' => 'title'],
            ],
            $nested['builder_sections'][0]['fields'][0]['fill_map'],
        );
    }
}
