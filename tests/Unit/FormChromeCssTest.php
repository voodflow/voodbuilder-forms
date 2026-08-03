<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormChromeCss;
use Voodflow\Vforms\Support\FormRenderer;
use Voodflow\Vforms\Support\FormTailwind;

/**
 * Admin Fill forms rely on semantic .vforms-* chrome when Filament has not
 * scanned FormTailwind utilities (slate/sky/gap-x-3 missing → invisible buttons).
 * Standalone view/embed lack Tailwind preflight, so chrome must honour [hidden].
 */
final class FormChromeCssTest extends TestCase
{
    public function test_style_tag_styles_ghost_buttons_and_checkbox_gap(): void
    {
        $css = FormChromeCss::styleTag();

        $this->assertStringContainsString('data-vforms-css', $css);
        $this->assertStringContainsString('.vforms-form-btn--ghost', $css);
        $this->assertStringContainsString('--vforms-brand', $css);
        $this->assertStringContainsString('background:var(--vforms-bg-muted)', $css);
        $this->assertStringContainsString('color:var(--vforms-text)', $css);
        $this->assertStringContainsString('.vforms-form-btn--primary', $css);
        $this->assertStringContainsString('.vforms-form-verify', $css);
        $this->assertStringContainsString('.vforms-check-row', $css);
        $this->assertStringContainsString('column-gap:.75rem', $css);
        $this->assertStringContainsString('.vforms-comparison-table', $css);
        $this->assertStringContainsString('.vforms-comparison-result--pass', $css);
        $this->assertStringContainsString('.vforms-check-description', $css);
    }

    public function test_style_tag_hides_html_hidden_despite_display_rules(): void
    {
        $css = FormChromeCss::styleTag();

        $this->assertStringContainsString('.vforms-form [hidden]{display:none!important}', $css);
        $this->assertStringContainsString('.vforms-form-panel{display:block', $css);
        $this->assertStringContainsString('.vforms-form-grid{display:grid', $css);
    }

    public function test_renderer_marks_inactive_step_panels_with_html_hidden(): void
    {
        $src = (string) file_get_contents(
            dirname(__DIR__, 2).'/src/Support/FormRenderer.php'
        );

        $this->assertStringContainsString("\$hidden = \$i === 0 ? '' : ' hidden';", $src);
        $this->assertStringContainsString('data-vforms-form-panel', $src);
        $this->assertTrue(class_exists(FormRenderer::class));
    }

    public function test_runtime_toggles_panel_hidden_for_steps(): void
    {
        $js = (string) file_get_contents(dirname(__DIR__, 2).'/resources/js/runtime/form-runtime.js');

        $this->assertStringContainsString('panel.hidden = n !== idx', $js);
        $this->assertStringContainsString('wireNavigation(form)', $js);
        $this->assertStringContainsString("data-vforms-form-mount", $js);
        $this->assertStringContainsString('function boot()', $js);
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
