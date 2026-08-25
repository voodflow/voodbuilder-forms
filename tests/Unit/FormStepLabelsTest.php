<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormChromeCss;
use Voodflow\Vforms\Support\FormStepLabels;

final class FormStepLabelsTest extends TestCase
{
    public function test_strips_numbered_prefix_for_stepper(): void
    {
        $this->assertSame('Studente', FormStepLabels::forStepper('1. Studente'));
        $this->assertSame('Docente', FormStepLabels::forStepper('2) Docente'));
        $this->assertSame('Locali', FormStepLabels::forStepper('3 - Locali'));
        $this->assertSame('Studente', FormStepLabels::forStepper('1Studente'));
        $this->assertSame('Studente', FormStepLabels::forStepper('Studente'));
        $this->assertSame('', FormStepLabels::forStepper('  '));
    }

    public function test_custom_css_sanitizes_breakouts(): void
    {
        $css = FormChromeCss::sanitizeCustomCss('.vforms-form-step{color:red}</style><script>alert(1)');
        $this->assertStringContainsString('.vforms-form-step{color:red}', $css);
        $this->assertStringNotContainsString('</style', $css);
        $this->assertStringNotContainsString('<script', $css);
        $this->assertStringContainsString('data-vforms-custom-css', FormChromeCss::customStyleTag('.x{color:red}'));
        $this->assertSame('', FormChromeCss::customStyleTag(''));
    }
}
