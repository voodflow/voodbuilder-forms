<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormHtmlContent;

final class FormHtmlContentTest extends TestCase
{
    public function test_sanitize_strips_scripts_and_keeps_safe_markup(): void
    {
        $html = FormHtmlContent::sanitize(
            '<p>Hello <strong>world</strong></p><script>alert(1)</script><a href="javascript:alert(1)">x</a>',
        );

        $this->assertStringContainsString('<p>Hello <strong>world</strong></p>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_from_field_prefers_content_over_default_and_help(): void
    {
        $this->assertSame(
            '<p>Body</p>',
            FormHtmlContent::fromField([
                'content' => '<p>Body</p>',
                'default' => '<p>Default</p>',
                'help' => 'Help',
            ]),
        );
    }

    public function test_renderer_uses_form_html_content(): void
    {
        $src = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Support/FormRenderer.php');
        $this->assertStringContainsString('FormHtmlContent::fromField', $src);
        $this->assertStringContainsString('data-vforms-field-type="html"', $src);

        $js = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/js/runtime/form-runtime.js');
        $this->assertStringContainsString('field.content || field.default || field.help', $js);
        $this->assertStringContainsString('html.innerHTML', $js);
    }
}
