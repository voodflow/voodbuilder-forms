<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormChromeCss;
use Voodflow\Vforms\Support\FormRenderer;
use Voodflow\Vforms\Support\FormTailwind;
use Voodflow\Vforms\Support\VoodbuilderThemeBridge;

/**
 * Admin Fill forms rely on semantic .vforms-* chrome when Filament has not
 * scanned FormTailwind utilities (slate/sky/gap-x-3 missing → invisible buttons).
 * Standalone view/embed lack Tailwind preflight, so chrome must honour [hidden]
 * and supply grid/gap/column utilities without a remote CDN.
 */
final class FormChromeCssTest extends TestCase
{
    public function test_style_tag_styles_ghost_buttons_and_checkbox_gap(): void
    {
        $css = FormChromeCss::styleTag();

        $this->assertStringContainsString('data-vforms-css', $css);
        $this->assertStringContainsString('.vforms-form-btn--ghost', $css);
        $this->assertStringContainsString('--vforms-brand', $css);
        $this->assertStringContainsString('background-color:var(--vforms-bg-muted)', $css);
        $this->assertStringContainsString('color:var(--vforms-text)', $css);
        $this->assertStringContainsString('font-size:inherit', $css);
        $this->assertStringContainsString('border:1px solid var(--vforms-divider)!important', $css);
        $this->assertStringContainsString('.vforms-form-btn--primary', $css);
        $this->assertStringContainsString('.vforms-form-verify', $css);
        $this->assertStringContainsString('flex-wrap:nowrap', $css);
        $this->assertStringContainsString('field-sizing:content', $css);
        $this->assertStringContainsString('.vforms-check-row', $css);
        $this->assertStringContainsString('column-gap:.75rem', $css);
        $this->assertStringContainsString('appearance:none', $css);
        $this->assertStringContainsString('.vforms-checkbox-input:checked', $css);
        $this->assertStringContainsString('color-scheme:light', $css);
        $this->assertStringContainsString('select.vforms-form-control', $css);
        $this->assertStringContainsString('background-image:url("data:image/svg+xml', $css);
        $this->assertStringContainsString('padding-right:2.35em', $css);
        $this->assertStringContainsString('input[type="date"]', $css);
        $this->assertStringContainsString('input[type="datetime-local"]', $css);
        $this->assertStringContainsString('webkit-calendar-picker-indicator', $css);
        $this->assertStringContainsString('.vforms-comparison-row--bypass', $css);
        $this->assertStringContainsString('.vforms-comparison-result--bypass', $css);
        $this->assertStringContainsString('.vforms-comparison-table', $css);
        $this->assertStringContainsString('.vforms-comparison-result--pass', $css);
        $this->assertStringContainsString('.vforms-tags__chip', $css);
        $this->assertStringContainsString('--color-vp-gray-soft', $css);
        $this->assertStringContainsString('.vforms-repeater', $css);
        $this->assertStringContainsString('.vforms-repeater__row', $css);
        $this->assertStringContainsString(
            '.vforms-repeater__row{display:flex;flex-direction:column;gap:.75rem;width:100%;border:1px solid var(--vforms-divider)!important;border-radius:.5rem!important;background-color:var(--vforms-bg)!important;padding:.75rem}',
            $css,
        );
        $this->assertStringContainsString('.vforms-calculated', $css);
        $this->assertStringContainsString(
            '.vforms-form-control[readonly],.vforms-form-control:disabled,.vforms-calculated{border-color:var(--vforms-divider)!important;background-color:var(--vforms-bg)!important',
            $css,
        );
        $this->assertStringNotContainsString(
            '.vforms-repeater__row{display:flex;flex-direction:column;gap:.75rem;width:100%;border:1px solid var(--vforms-divider)!important;border-radius:.5rem!important;background-color:var(--vforms-bg-muted)!important;padding:.75rem}',
            $css,
        );
        $this->assertStringContainsString('.vforms-form .md\:grid-cols-2', $css);
        $this->assertStringContainsString('.vforms-form-verify-status[data-state="ok"],.vforms-form-field-error[data-state="ok"]{color:#15803d}', $css);
        $this->assertStringContainsString('.vforms-form-verify-status[data-state="error"]', $css);
    }

    public function test_voodbuilder_bridge_overrides_muted_verify_status_colors(): void
    {
        // Published VoodBuilder pages skip FormChromeCss inside form markup;
        // VoodbuilderThemeBridge CSS must color data-state itself (muted rule
        // uses !important and beats purged text-green-* utilities).
        $theme = dirname(__DIR__, 2) . '/resources/css/voodbuilder-bridge.css';
        $this->assertFileExists($theme);
        $css = (string) file_get_contents($theme);

        $this->assertStringContainsString(
            ".vforms-form-verify-status[data-state='ok']",
            $css,
        );
        $this->assertStringContainsString('color: #15803d !important', $css);
        $this->assertStringContainsString(
            ".vforms-form-verify-status[data-state='error']",
            $css,
        );
        $this->assertStringContainsString('color: #b91c1c !important', $css);
        $this->assertStringContainsString('data-vforms-voodbuilder-bridge', VoodbuilderThemeBridge::bridgeStyleTag());
        $this->assertStringContainsString('/vendor/vforms/form-chrome.css', VoodbuilderThemeBridge::canvasStyleUrls()[0]);
    }

    public function test_style_tag_hides_html_hidden_despite_display_rules(): void
    {
        $css = FormChromeCss::styleTag();

        $this->assertStringContainsString('.vforms-form [hidden]{display:none!important}', $css);
        $this->assertStringContainsString('.vforms-form-panel{display:block', $css);
        $this->assertStringContainsString('.vforms-form-grid', $css);
        $this->assertStringContainsString('display:grid', $css);
    }

    public function test_style_tag_keeps_panel_grid_when_both_classes_present(): void
    {
        $css = FormChromeCss::styleTag();

        // Steps put panel + grid on the same node; panel alone must not win with display:block.
        $this->assertStringContainsString('.vforms-form-panel.vforms-form-grid{display:grid', $css);
        $this->assertStringContainsString('.vforms-form-field--half{grid-column:span 3 / span 3}', $css);
        $this->assertStringContainsString('.vforms-form .gap-5{gap:1.25rem}', $css);
        $this->assertStringContainsString('.vforms-form-message--box', $css);
        $this->assertStringContainsString('padding:.9em 1.15em!important', $css);
        $this->assertStringContainsString('.vforms-form-result', $css);
        $this->assertStringContainsString('.vforms-form.is-submitted', $css);
        $this->assertStringContainsString('.vforms-form-steps--progress', $css);
        $this->assertStringContainsString('.vforms-form-steps--circles', $css);
        $this->assertStringContainsString('.vforms-form-steps--simple', $css);
        $this->assertStringContainsString('.vforms-form .vforms-form-steps--progress', $css);
        $this->assertStringContainsString('visibility: hidden', $css);
        $this->assertStringContainsString('visibility: visible !important', $css);
        $this->assertStringContainsString('data-vforms-steps-css', FormChromeCss::stepsStyleTag());
        $this->assertStringContainsString('--vforms-steps-brand', FormChromeCss::stepsCss());
        $this->assertStringContainsString('border-radius:.5rem!important', $css);
        $this->assertStringContainsString('vforms-form-message--box', FormTailwind::MESSAGE_OK);
        $this->assertStringContainsString('vforms-form-result', FormTailwind::RESULT);
        $this->assertStringContainsString('vforms-form-message--box', FormTailwind::COMPARISON_EMPTY);
        $this->assertStringContainsString('.vforms-form .hidden', $css);
        $this->assertStringContainsString('.vforms-form .md\:grid-cols-6', $css);
        $this->assertStringContainsString('.vforms-form .md\:col-span-3', $css);
    }

    public function test_renderer_marks_inactive_step_panels_with_html_hidden(): void
    {
        $src = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Support/FormRenderer.php'
        );

        $this->assertStringContainsString("\$hidden = \$i === 0 ? '' : ' hidden';", $src);
        $this->assertStringContainsString('data-vforms-form-panel', $src);
        $this->assertStringContainsString('data-vforms-form-message', $src);
        $this->assertStringContainsString('data-vforms-form-result', $src);
        $this->assertStringContainsString('data-vforms-form-name', $src);
        $this->assertStringContainsString('renderResultPanel', $src);
        $this->assertTrue(class_exists(FormRenderer::class));
    }

    public function test_runtime_toggles_panel_hidden_for_steps(): void
    {
        $js = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/js/runtime/form-runtime.js');

        $this->assertStringContainsString('panel.hidden = n !== idx', $js);
        $this->assertStringContainsString('wireNavigation(form)', $js);
        $this->assertStringContainsString('data-vforms-form-mount', $js);
        $this->assertStringContainsString('function boot(force)', $js);
    }

    public function test_tailwind_constants_include_semantic_hooks(): void
    {
        $this->assertStringContainsString('vforms-form-btn--ghost', FormTailwind::BTN_GHOST);
        $this->assertStringContainsString('vforms-form-btn--primary', FormTailwind::BTN_PRIMARY);
        $this->assertStringContainsString('vforms-check-row', FormTailwind::CHECK_ROW);
        $this->assertStringContainsString('vforms-check-control', FormTailwind::CHECK_CONTROL);
        $this->assertStringContainsString('vforms-form-verify', FormTailwind::VERIFY_ROW);
        $this->assertStringContainsString('vforms-form', FormTailwind::FORM);
        $this->assertSame('vforms-form-steps', FormTailwind::STEPS);
        $this->assertSame('vforms-form-step', FormTailwind::STEP);
        $this->assertSame('vforms-form-step__index', FormTailwind::STEP_INDEX);
        $this->assertStringContainsString('text-inherit', FormTailwind::FORM);
        $this->assertStringContainsString('leading-relaxed', FormTailwind::FORM);
        $this->assertStringContainsString('border-solid', FormTailwind::CONTROL);
        $this->assertStringContainsString('border-vp-divider', FormTailwind::CONTROL);
        $this->assertStringContainsString('bg-vp-bg-elv', FormTailwind::CONTROL);
        $this->assertStringContainsString('vforms-repeater', FormTailwind::REPEATER);
        $this->assertStringContainsString('border-solid', FormTailwind::REPEATER_ROW);
        $this->assertStringContainsString('bg-vp-bg-elv', FormTailwind::REPEATER_ROW);
        $this->assertStringNotContainsString('bg-vp-bg-alt', FormTailwind::REPEATER_ROW);
        $this->assertStringContainsString('vforms-form-control', FormTailwind::CALCULATED);
        $this->assertStringContainsString('border-solid', FormTailwind::CALCULATED);
        $this->assertStringContainsString('bg-vp-bg-elv', FormTailwind::CALCULATED);
        $this->assertStringNotContainsString('border-dashed', FormTailwind::CALCULATED);
    }

    public function test_runtime_js_keeps_semantic_button_and_checkbox_hooks(): void
    {
        $js = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/js/runtime/form-runtime.js');

        $this->assertStringContainsString("btnGhost: 'vforms-form-btn vforms-form-btn--ghost", $js);
        $this->assertStringContainsString("checkRow: 'vforms-check-row", $js);
        $this->assertStringContainsString("verifyRow: 'vforms-form-verify", $js);
        $this->assertStringContainsString('setFieldVisibility', $js);
        $this->assertStringContainsString('vforms-form-field--hidden', $js);
        $this->assertStringContainsString('resolveVisibilityActual', $js);
        $this->assertStringContainsString('visibilityRulesList', $js);
        $this->assertStringContainsString('results.length === 0 ? false', $js);
        $this->assertStringContainsString("steps: 'vforms-form-steps'", $js);
        $this->assertStringContainsString('stepDisplayLabel', $js);
        $this->assertStringContainsString('text-inherit leading-relaxed', $js);
        $this->assertStringContainsString('border-solid border-vp-divider', $js);
        $this->assertStringContainsString("calculated: 'vforms-calculated vforms-form-control", $js);
        $this->assertStringContainsString("repeaterRow: 'vforms-repeater__row", $js);
        $this->assertStringContainsString('bg-vp-bg-elv p-3 flex flex-col gap-3', $js);
        $this->assertStringNotContainsString("repeaterRow: 'vforms-repeater__row rounded-lg border border-solid border-vp-divider bg-vp-bg-alt", $js);
        $this->assertStringContainsString('repeaterRemove:', $js);
        $this->assertStringNotContainsString('border-dashed border-vp-divider bg-vp-gray-soft', $js);
        $this->assertStringContainsString('e.preventDefault()', $js);
        $this->assertStringContainsString('data-vforms-nestable', $js);
        $this->assertStringContainsString('rebootMountsIn', $js);
        $this->assertStringContainsString('function namedControls', $js);
    }

    public function test_renderer_can_emit_nestable_role_form(): void
    {
        $src = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Support/FormRenderer.php'
        );

        $this->assertStringContainsString('bool $nestable = false', $src);
        $this->assertStringContainsString('data-vforms-nestable="1"', $src);
        $this->assertStringContainsString('role="form"', $src);
        $this->assertStringContainsString(
            "\$submitType = \$nestable ? 'button' : 'submit'",
            $src,
            'Nestable Builder preview must not emit type=submit inside Filament\'s form.',
        );
        $this->assertStringContainsString(
            "(\$required && ! \$nestable) ? ' required' : ''",
            $src,
            'Nestable preview must not emit HTML required (blocks Filament Save).',
        );
        $js = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/js/runtime/form-runtime.js');
        $this->assertStringContainsString("el.removeAttribute('required')", $js);
    }
}
