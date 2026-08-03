<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormChromeCss;
use Voodflow\Vforms\Support\FormTailwind;

/**
 * Admin Fill forms rely on semantic .vforms-* chrome when Filament has not
 * scanned FormTailwind utilities (slate/sky/gap-x-3 missing → invisible buttons).
 */
final class FormChromeCssTest extends TestCase
{
    public function test_style_tag_styles_ghost_buttons_and_checkbox_gap(): void
    {
        $css = FormChromeCss::styleTag();

        $this->assertStringContainsString('data-vforms-css', $css);
        $this->assertStringContainsString('.vforms-form-btn--ghost', $css);
        $this->assertStringContainsString('background:#e2e8f0', $css);
        $this->assertStringContainsString('color:#0f172a', $css);
        $this->assertStringContainsString('.vforms-form-btn--primary', $css);
        $this->assertStringContainsString('.vforms-form-verify', $css);
        $this->assertStringContainsString('.vforms-check-row', $css);
        $this->assertStringContainsString('column-gap:.75rem', $css);
        $this->assertStringContainsString('.vforms-check-description', $css);
    }

    public function test_tailwind_constants_include_semantic_hooks(): void
    {
        $this->assertStringContainsString('vforms-form-btn--ghost', FormTailwind::BTN_GHOST);
        $this->assertStringContainsString('vforms-form-btn--primary', FormTailwind::BTN_PRIMARY);
        $this->assertStringContainsString('vforms-check-row', FormTailwind::CHECK_ROW);
        $this->assertStringContainsString('vforms-check-control', FormTailwind::CHECK_CONTROL);
        $this->assertStringContainsString('vforms-form-verify', FormTailwind::VERIFY_ROW);
        $this->assertStringContainsString('vforms-form', FormTailwind::FORM);
    }

    public function test_runtime_js_keeps_semantic_button_and_checkbox_hooks(): void
    {
        $js = (string) file_get_contents(dirname(__DIR__, 2).'/resources/js/runtime/form-runtime.js');

        $this->assertStringContainsString("btnGhost: 'vforms-form-btn vforms-form-btn--ghost", $js);
        $this->assertStringContainsString("checkRow: 'vforms-check-row", $js);
        $this->assertStringContainsString("verifyRow: 'vforms-form-verify", $js);
    }
}
