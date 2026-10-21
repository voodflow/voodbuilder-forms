<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FillMap;
use Voodflow\Vforms\Support\FormBuilderPreview;

final class FillMapTest extends TestCase
{
    public function test_apply_to_payload_copies_meta_into_targets(): void
    {
        $payload = FillMap::applyToPayload(
            ['user_email' => 'a@example.com', 'clearance_email' => 'old@example.com'],
            ['clearance_email' => 'email', 'user_name' => 'name'],
            ['email' => 'a@example.com', 'name' => 'Ada'],
        );

        $this->assertSame('a@example.com', $payload['clearance_email']);
        $this->assertSame('Ada', $payload['user_name']);
        $this->assertSame('a@example.com', $payload['user_email']);
    }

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

    public function test_suggest_mappings_by_name_suffix(): void
    {
        $fields = [
            ['name' => 'student_matricola', 'label' => 'Verify'],
            ['name' => 'student_first_name', 'label' => 'Nome'],
            ['name' => 'student_last_name', 'label' => 'Cognome'],
            ['name' => 'student_email', 'label' => 'Email'],
            ['name' => 'unrelated', 'label' => 'X'],
        ];
        $meta = ['first_name', 'last_name', 'email', 'name', 'training_level'];

        $this->assertSame(
            [
                'student_first_name' => 'first_name',
                'student_last_name' => 'last_name',
                'student_email' => 'email',
            ],
            FillMap::suggestMappings($fields, $meta, 'student_matricola'),
        );
    }

    public function test_suggest_does_not_cross_match_first_and_last_name(): void
    {
        $fields = [
            ['name' => 'student_first_name'],
            ['name' => 'student_last_name'],
        ];
        $meta = ['first_name', 'last_name'];

        $suggested = FillMap::suggestMappings($fields, $meta);

        $this->assertSame('first_name', $suggested['student_first_name'] ?? null);
        $this->assertSame('last_name', $suggested['student_last_name'] ?? null);
        $this->assertNotSame('last_name', $suggested['student_first_name'] ?? null);
        $this->assertNotSame('first_name', $suggested['student_last_name'] ?? null);
    }

    public function test_suggest_prefers_longer_meta_tail_over_bare_name(): void
    {
        $fields = [
            ['name' => 'student_first_name'],
        ];

        $this->assertSame(
            ['student_first_name' => 'first_name'],
            FillMap::suggestMappings($fields, ['name', 'first_name']),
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
