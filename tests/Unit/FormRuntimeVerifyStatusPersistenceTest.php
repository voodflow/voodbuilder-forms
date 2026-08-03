<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Contract checks on form-runtime.js: verify status must survive post-verify runChecks.
 */
final class FormRuntimeVerifyStatusPersistenceTest extends TestCase
{
    public function test_runtime_preserves_verify_ok_across_run_checks(): void
    {
        $path = dirname(__DIR__, 2).'/resources/js/runtime/form-runtime.js';
        $this->assertFileExists($path);

        $source = (string) file_get_contents($path);

        $this->assertStringContainsString(
            'keepFieldStatus',
            $source,
            'Verify click must pass keepFieldStatus so runChecks does not clear the message.',
        );
        $this->assertStringContainsString(
            'preserveVerifyOk',
            $source,
            'runChecks must preserve visible verify success (data-state=ok).',
        );
        $this->assertStringContainsString(
            "statusEl.dataset.state === 'ok'",
            $source,
        );
        $this->assertMatchesRegularExpression(
            '/if\s*\(\s*!checkResult\.blocked\s*\)\s*\{\s*setFieldError\(\s*fieldName,\s*okMsg/',
            $source,
            'After verify + runChecks, success message must be re-applied when not blocked.',
        );
        $this->assertStringContainsString(
            'fieldValue(fieldName)',
            $source,
            'Verify must read tags/multi values via fieldValue, not form.elements[name].value.',
        );
        $this->assertStringContainsString(
            'payloadAfterFill',
            $source,
            'After verify meta-fill, visibility must run even when checks blocked (show Continua comunque).',
        );
        $this->assertStringContainsString(
            'applyVisibility(payloadAfterFill)',
            $source,
        );
        $this->assertStringContainsString(
            'setFieldVisibility',
            $source,
            'Visibility must toggle semantic vforms-form-field--hidden (not only Tailwind .hidden).',
        );
        $this->assertStringContainsString(
            'resolveVisibilityActual',
            $source,
            'Visibility rules must read resolved.* paths after verify meta-fill.',
        );
        $this->assertStringContainsString(
            'clearStaleCheckErrors',
            $source,
            'Passing checks (bypass OR) must clear stale blocking field errors.',
        );
        $this->assertStringContainsString(
            'keepFieldStatus',
            $source,
        );
        $this->assertStringContainsString(
            'result.data.found && runClientChecks',
            $source,
            'Found-but-blocked verify must re-run client checks and keep the error message.',
        );
        $this->assertStringContainsString(
            'panel && panel.hidden',
            $source,
            'Clear-on-hide must not wipe values when the step panel is inactive.',
        );
    }
}
