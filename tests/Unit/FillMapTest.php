<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FillMap;
use Voodflow\Vforms\Support\FormBuilderPreview;

final class FillMapTest extends TestCase
{
    public function test_to_assoc_from_map_and_repeater_rows(): void
    {
        $this->assertSame(
            [
                'student_first_name' => 'first_name',
                'student_email' => 'email',
            ],
            FillMap::toAssoc([
                'student_first_name' => 'first_name',
                'student_email' => 'email',
            ]),
        );

        $this->assertSame(
            [
                'student_first_name' => 'first_name',
                'student_email' => 'email',
            ],
            FillMap::toAssoc([
                ['key' => 'student_first_name', 'value' => 'first_name'],
                ['target' => 'student_email', 'meta' => 'email'],
                ['key' => '', 'value' => 'ignored'],
            ]),
        );

        $this->assertSame(
            ['student_first_name' => 'first_name'],
            FillMap::toAssoc([
                'uuid-1' => ['key' => 'student_first_name', 'value' => 'first_name'],
                'uuid-2' => ['key' => '', 'value' => ''],
            ]),
        );
    }

    public function test_to_repeater_items_and_looks_like_assoc(): void
    {
        $this->assertTrue(FillMap::looksLikeAssoc([
            'student_first_name' => 'first_name',
        ]));
        $this->assertFalse(FillMap::looksLikeAssoc([
            ['key' => 'student_first_name', 'value' => 'first_name'],
        ]));
        $this->assertFalse(FillMap::looksLikeAssoc([]));

        $this->assertSame(
            [
                ['key' => 'student_first_name', 'value' => 'first_name'],
            ],
            FillMap::toRepeaterItems([
                'student_first_name' => 'first_name',
            ]),
        );
    }

    public function test_preview_normalizes_repeater_shaped_fill_map(): void
    {
        $schema = FormBuilderPreview::normalizeFillMaps([
            'fields' => [
                [
                    'name' => 'student_matricola',
                    'fill_map' => [
                        'row-1' => ['key' => 'student_first_name', 'value' => 'first_name'],
                    ],
                ],
            ],
        ]);

        $this->assertSame(
            ['student_first_name' => 'first_name'],
            $schema['fields'][0]['fill_map'],
        );
    }
}
