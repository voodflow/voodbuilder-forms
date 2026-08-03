<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormPublicTheme;
use Voodflow\Vforms\Support\FormPublicUrls;

final class FormPublicThemeTest extends TestCase
{
    public function test_sanitize_hex_accepts_short_and_long(): void
    {
        $this->assertSame('#aabbcc', FormPublicTheme::sanitizeHex('#abc'));
        $this->assertSame('#3451b2', FormPublicTheme::sanitizeHex('3451b2'));
        $this->assertSame('#0ea5e9', FormPublicTheme::sanitizeHex('#0EA5E9'));
        $this->assertNull(FormPublicTheme::sanitizeHex('not-a-color'));
        $this->assertNull(FormPublicTheme::sanitizeHex('rgb(1,2,3)'));
        $this->assertNull(FormPublicTheme::sanitizeHex('#zzzzzz'));
    }

    public function test_normalize_mode(): void
    {
        $this->assertSame('light', FormPublicTheme::normalizeMode(null));
        $this->assertSame('light', FormPublicTheme::normalizeMode('weird'));
        $this->assertSame('dark', FormPublicTheme::normalizeMode('DARK'));
        $this->assertSame('auto', FormPublicTheme::normalizeMode('auto'));
    }

    public function test_from_request_applies_brand_and_dark_style_block(): void
    {
        $request = Request::create('/forms/x/embed', 'GET', [
            'theme' => 'dark',
            'brand' => '#0ea5e9',
            'brand2' => '#0284c7',
        ]);

        $theme = FormPublicTheme::fromRequest($request);

        $this->assertSame('dark', $theme['mode']);
        $this->assertSame('dark', $theme['html_class']);
        $this->assertSame('#0ea5e9', $theme['css_vars']['--color-vp-brand-1']);
        $this->assertSame('#0284c7', $theme['css_vars']['--color-vp-brand-2']);

        $css = FormPublicTheme::styleBlock($theme);
        $this->assertStringContainsString(':root{', $css);
        $this->assertStringContainsString('--color-vp-bg:#1b1b1f', $css);
        $this->assertStringNotContainsString('@media', $css);
    }

    public function test_auto_theme_emits_prefers_color_scheme(): void
    {
        $request = Request::create('/forms/x/view', 'GET', ['theme' => 'auto']);
        $css = FormPublicTheme::styleBlock(FormPublicTheme::fromRequest($request));

        $this->assertStringContainsString('@media (prefers-color-scheme: dark)', $css);
        $this->assertStringContainsString('--color-vp-bg:#f8fafc', $css);
        $this->assertStringContainsString('--color-vp-bg:#1b1b1f', $css);
    }

    public function test_append_appearance_query_skips_default_light(): void
    {
        $url = 'https://example.test/forms/demo/embed?embed_token=abc';

        $this->assertSame(
            $url,
            FormPublicUrls::appendAppearanceQuery($url, ['theme' => 'light']),
        );

        $withDark = FormPublicUrls::appendAppearanceQuery($url, [
            'theme' => 'dark',
            'brand' => '#0ea5e9',
        ]);
        $this->assertStringContainsString('theme=dark', $withDark);
        $this->assertStringContainsString('brand=%230ea5e9', $withDark);
    }

    public function test_mix_toward_moves_color(): void
    {
        $mixed = FormPublicTheme::mixToward('#000000', '#ffffff', 0.5);
        $this->assertSame('#808080', $mixed);
    }
}
