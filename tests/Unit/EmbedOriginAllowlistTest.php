<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\EmbedFramingHeaders;
use Voodflow\Vforms\Support\EmbedOriginAllowlist;
use Voodflow\Vforms\Support\FormAccess;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\RuntimeSecurity;

final class EmbedOriginAllowlistTest extends TestCase
{
    public function test_normalizes_valid_origins(): void
    {
        $this->assertSame('https://partner.example', EmbedOriginAllowlist::normalize('https://partner.example'));
        $this->assertSame('https://partner.example', EmbedOriginAllowlist::normalize('https://partner.example/'));
        $this->assertSame('http://localhost:3000', EmbedOriginAllowlist::normalize('http://localhost:3000'));
        $this->assertSame('https://partner.example:8443', EmbedOriginAllowlist::normalize('HTTPS://Partner.Example:8443'));
    }

    public function test_rejects_wildcards_and_unsafe_schemes(): void
    {
        $this->assertNull(EmbedOriginAllowlist::normalize('*'));
        $this->assertNull(EmbedOriginAllowlist::normalize('https://*.example.com'));
        $this->assertNull(EmbedOriginAllowlist::normalize('null'));
        $this->assertNull(EmbedOriginAllowlist::normalize('javascript:alert(1)'));
        $this->assertNull(EmbedOriginAllowlist::normalize('data:text/html,hi'));
        $this->assertNull(EmbedOriginAllowlist::normalize('ftp://files.example'));
        $this->assertNull(EmbedOriginAllowlist::normalize('https://partner.example/path'));
        $this->assertNull(EmbedOriginAllowlist::normalize('not-a-url'));
        $this->assertNull(EmbedOriginAllowlist::normalize(''));
    }

    public function test_normalize_list_dedupes_and_drops_invalid(): void
    {
        $list = EmbedOriginAllowlist::normalizeList([
            'https://a.example',
            '*',
            'https://a.example/',
            'javascript:x',
            'https://b.example',
            null,
            123,
        ]);

        $this->assertSame(['https://a.example', 'https://b.example'], $list);
    }

    public function test_frame_ancestors_always_includes_self(): void
    {
        $this->assertSame("'self'", EmbedOriginAllowlist::frameAncestorsValue([]));
        $this->assertSame(
            "'self' https://partner.example",
            EmbedOriginAllowlist::frameAncestorsValue(['https://partner.example', '*']),
        );
    }

    public function test_x_frame_options_only_when_allowlist_empty(): void
    {
        $this->assertSame('SAMEORIGIN', EmbedOriginAllowlist::xFrameOptions([]));
        $this->assertNull(EmbedOriginAllowlist::xFrameOptions(['https://partner.example']));
    }

    public function test_parent_allowed_rules(): void
    {
        $app = 'https://forms.example';

        $this->assertTrue(EmbedOriginAllowlist::parentIsAllowed(null, [], $app));
        $this->assertTrue(EmbedOriginAllowlist::parentIsAllowed('https://forms.example', [], $app));
        $this->assertFalse(EmbedOriginAllowlist::parentIsAllowed('https://evil.example', [], $app));
        $this->assertTrue(EmbedOriginAllowlist::parentIsAllowed(
            'https://partner.example',
            ['https://partner.example'],
            $app,
        ));
        $this->assertFalse(EmbedOriginAllowlist::parentIsAllowed(
            'https://evil.example',
            ['https://partner.example'],
            $app,
        ));
    }

    public function test_detect_parent_origin_from_referer(): void
    {
        $request = Request::create('https://forms.example/forms/demo/embed', 'GET', server: [
            'HTTP_REFERER' => 'https://partner.example/page',
        ]);

        $this->assertSame('https://partner.example', EmbedOriginAllowlist::detectParentOrigin($request));
    }

    public function test_framing_headers_on_response(): void
    {
        $form = new class extends Form
        {
            public function settings(): array
            {
                return ['allowed_embed_origins' => ['https://partner.example', '*']];
            }
        };

        $response = new Response('ok');
        EmbedFramingHeaders::apply($response, $form);

        $this->assertSame(
            "frame-ancestors 'self' https://partner.example",
            $response->headers->get('Content-Security-Policy'),
        );
        $this->assertNull($response->headers->get('X-Frame-Options'));
    }

    public function test_framing_headers_sameorigin_when_allowlist_empty(): void
    {
        $form = new class extends Form
        {
            public function settings(): array
            {
                return ['allowed_embed_origins' => []];
            }
        };

        $response = new Response('ok');
        EmbedFramingHeaders::apply($response, $form);

        $this->assertSame("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
    }

    public function test_public_schema_strips_embed_allowlist(): void
    {
        $schema = RuntimeSecurity::publicSchema([
            'fields' => [],
            'settings' => [
                'allowed_embed_origins' => ['https://partner.example'],
                'submit_label' => 'Go',
            ],
        ]);

        $this->assertArrayNotHasKey('allowed_embed_origins', $schema['settings']);
        $this->assertSame('Go', $schema['settings']['submit_label']);
    }

    public function test_schema_defaults_include_empty_allowlist(): void
    {
        $settings = FormSchemaDefaults::settings();
        $this->assertSame([], $settings['allowed_embed_origins']);
    }

    public function test_public_runtime_gate_still_requires_front_flag(): void
    {
        $form = new class extends Form
        {
            public $enabled = true;

            /** @var array<string, mixed> */
            public array $fakeSettings = [];

            public function settings(): array
            {
                return $this->fakeSettings;
            }
        };

        $form->fakeSettings = [
            'available_in_editor' => false,
            'allowed_embed_origins' => ['https://partner.example'],
        ];
        $this->assertFalse(FormAccess::allowsPublicRuntime($form));

        $form->fakeSettings['available_in_editor'] = true;
        $this->assertTrue(FormAccess::allowsPublicRuntime($form));
    }
}
