<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\Templates\FormTemplateCatalog;

final class FormTemplateCatalogTest extends TestCase
{
    public function test_dummyjson_pack_lists_templates_and_data_sources(): void
    {
        $sources = FormTemplateCatalog::dataSources('dummyjson');
        $this->assertNotEmpty($sources);

        $slugs = array_map(static fn (array $row): string => (string) ($row['slug'] ?? ''), $sources);
        $this->assertContains('dummyjson-products-search', $slugs);
        $this->assertContains('dummyjson-http-ok', $slugs);

        $list = FormTemplateCatalog::list('dummyjson');
        $this->assertGreaterThanOrEqual(6, count($list));

        $ids = array_column($list, 'id');
        $this->assertContains('dummyjson-contact-conditional', $ids);
        $this->assertContains('dummyjson-product-request', $ids);
        $this->assertContains('dummyjson-support-ticket', $ids);
        $this->assertContains('dummyjson-recipe-planner', $ids);
        $this->assertContains('dummyjson-lead-capture', $ids);
        $this->assertContains('dummyjson-event-rsvp', $ids);

        $this->assertSame('dummyjson-contact-conditional', $list[0]['id']);

        $contact = $list[0];
        $this->assertSame('Contact', $contact['category']);
        $this->assertSame('o-envelope', $contact['icon']);
        $this->assertGreaterThan(0, $contact['field_count']);
        $this->assertStringContainsString('Contact', (string) $contact['name']);

        $categories = FormTemplateCatalog::categories('dummyjson');
        $this->assertContains('Contact', $categories);
        $this->assertContains('Commerce', $categories);
    }

    public function test_expand_form_merges_schema_defaults_and_icon(): void
    {
        $tpl = FormTemplateCatalog::find('dummyjson-contact-conditional');
        $this->assertNotNull($tpl);

        $expanded = FormTemplateCatalog::expandForm($tpl);
        $this->assertSame('tpl-dummyjson-contact', $expanded['slug']);
        $this->assertArrayHasKey('settings', $expanded['schema']);
        $this->assertSame('o-envelope', $expanded['schema']['settings']['icon'] ?? null);
        $this->assertNotEmpty($expanded['schema']['fields']);
        $this->assertStringContainsString('Conditional', $expanded['name']);

        $first = $expanded['schema']['fields'][0];
        $this->assertArrayHasKey('visibility', $first);
        $this->assertArrayHasKey('required', $first);

        $conditional = null;
        foreach ($expanded['schema']['fields'] as $field) {
            if (($field['name'] ?? '') === 'company_name') {
                $conditional = $field;

                break;
            }
        }

        $this->assertIsArray($conditional);
        $this->assertSame('when', $conditional['visibility']['mode'] ?? null);
        $this->assertSame('Company', $conditional['label'] ?? null);
    }

    public function test_template_sample_content_is_english(): void
    {
        foreach (FormTemplateCatalog::all('dummyjson') as $tpl) {
            $blob = json_encode($tpl, JSON_UNESCAPED_UNICODE);
            $this->assertIsString($blob);
            $this->assertDoesNotMatchRegularExpression('/[àèéìòùÀÈÉÌÒÙ]/u', $blob);
            $this->assertArrayHasKey('category', $tpl);
            $this->assertArrayHasKey('icon', $tpl);
        }
    }
}
