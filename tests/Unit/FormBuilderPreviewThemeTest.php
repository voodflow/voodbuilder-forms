<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormBuilderPreviewTheme;

final class FormBuilderPreviewThemeTest extends TestCase
{
    public function test_css_vars_include_brand_and_surface_tokens(): void
    {
        $light = FormBuilderPreviewTheme::cssVars(dark: false);
        $dark = FormBuilderPreviewTheme::cssVars(dark: true);

        $this->assertArrayHasKey('--color-vp-brand-1', $light);
        $this->assertArrayHasKey('--color-vp-brand-2', $light);
        $this->assertArrayHasKey('--color-vp-bg', $light);
        $this->assertArrayHasKey('--color-vp-text-1', $light);
        $this->assertNotSame('', (string) $light['--color-vp-brand-1']);

        $this->assertArrayHasKey('--color-vp-brand-1', $dark);
        $this->assertNotSame($light['--color-vp-bg'], $dark['--color-vp-bg']);
    }
}
