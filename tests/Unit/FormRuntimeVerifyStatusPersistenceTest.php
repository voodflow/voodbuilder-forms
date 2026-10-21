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
        $path = dirname(__DIR__, 2) . '/resources/js/runtime/form-runtime.js';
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
            'After verify meta-fill, visibility must run even when checks blocked (show bypass field).',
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
            'function namedControls',
            $source,
            'Builder preview nestable div[role=form] must resolve fields without HTMLFormElement.elements.',
        );
        $this->assertStringContainsString(
            'namedControls(form, name)',
            $source,
            'fieldValue must use namedControls for nestable preview shells.',
        );
        $this->assertStringContainsString(
            'function coerceFillMap',
            $source,
            'fill_map may arrive as assoc, list rows, or Repeater UUID map.',
        );
        $this->assertStringContainsString(
            'function resolveFillMap',
            $source,
            'Verify fill must resolve fill_map from schema or data-vforms-fill-map (empty {} is not a map).',
        );
        $this->assertStringContainsString(
            'applyFillMapToTargets',
            $source,
        );
        $this->assertStringContainsString(
            'clearFillMapTargets',
            $source,
            'Verify not-found must clear fields previously filled via fill_map (student/teacher).',
        );
        $this->assertStringContainsString(
            'clearConfiguredFields',
            $source,
            'Verify identity change must wipe clear_fields (e.g. labs tags from a prior person).',
        );
        $this->assertStringContainsString(
            'vforms:clear-field',
            $source,
            'Tags must reset in-memory selection when cleared, not only the DOM chips.',
        );
        $this->assertStringContainsString(
            'function applyDisplayTemplates',
            $source,
            'Fields with display_template must resolve tokens after verify / lookup.',
        );
        $this->assertStringContainsString(
            "replace(/\\s+/g, ' ')",
            $source,
            'Display templates collapse authored newlines into a single sentence.',
        );
        $this->assertStringContainsString(
            'function resolveConditionals',
            $source,
            'Display templates support {{#if}} / {{else}} / {{/if}} blocks.',
        );
        $this->assertStringContainsString(
            'data-vforms-display-template',
            $source,
        );
        $this->assertStringContainsString(
            '!result.data.found',
            $source,
        );
        $this->assertStringContainsString(
            'panel && panel.hidden',
            $source,
            'Clear-on-hide must not wipe values when the step panel is inactive.',
        );
        $this->assertStringContainsString(
            'function refreshProgressionGate',
            $source,
            'Steps Continue must stay disabled until required verify on the step has resolved.',
        );
        $this->assertStringContainsString(
            'stepMissingRequiredVerify',
            $source,
        );
        $this->assertStringContainsString(
            'vformsCheckBlocked',
            $source,
            'Check blockers must be tracked separately from missing verify.',
        );
        $this->assertStringContainsString(
            '_vformsRefreshProgressionGate',
            $source,
            'Step navigation must re-apply the verify/check gate after show().',
        );
        $this->assertStringContainsString(
            "getAttribute('data-vforms-nestable') === '1'",
            $source,
            'Nestable preview must detach controls from the parent Filament form.',
        );
        $this->assertStringContainsString(
            "'_vforms_detached_'",
            $source,
        );
    }
}
