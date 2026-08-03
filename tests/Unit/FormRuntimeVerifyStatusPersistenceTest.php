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
    }
}
