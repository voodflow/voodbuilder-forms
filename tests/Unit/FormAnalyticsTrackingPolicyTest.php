<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Analytics must count real fills only (Fill / public / embed), not Edit/preview,
 * and must not double-count remounts.
 */
final class FormAnalyticsTrackingPolicyTest extends TestCase
{
    public function test_runtime_skips_admin_preview_and_dedupes_views(): void
    {
        $path = dirname(__DIR__, 2) . '/resources/js/runtime/form-runtime.js';
        $this->assertFileExists($path);
        $source = (string) file_get_contents($path);

        $this->assertStringContainsString('function analyticsAllowed', $source);
        $this->assertStringContainsString('function analyticsEventAlreadySent', $source);
        $this->assertStringContainsString("data-vforms-analytics-context') === 'fill'", $source);
        $this->assertStringContainsString("data-vforms-builder-preview') === '1'", $source);
        $this->assertStringContainsString("channel === 'admin'", $source);
        $this->assertStringContainsString('_context: context', $source);
        $this->assertStringContainsString('vformsHydrating', $source);
        $this->assertStringContainsString('canTrackAnalytics', $source);
    }

    public function test_fill_form_opts_into_tracking(): void
    {
        $path = dirname(__DIR__, 2) . '/resources/views/filament/pages/fill-form.blade.php';
        $this->assertFileExists($path);
        $source = (string) file_get_contents($path);

        $this->assertStringContainsString('data-vforms-track="1"', $source);
        $this->assertStringContainsString('data-vforms-analytics-context="fill"', $source);
        $this->assertStringNotContainsString('@push(\'scripts\')', $source);
    }

    public function test_builder_preview_is_not_opted_into_fill_tracking(): void
    {
        $path = dirname(__DIR__, 2) . '/resources/views/filament/builder-preview.blade.php';
        $this->assertFileExists($path);
        $source = (string) file_get_contents($path);

        $this->assertStringContainsString('data-vforms-builder-preview="1"', $source);
        $this->assertStringNotContainsString('data-vforms-analytics-context="fill"', $source);
        $this->assertStringNotContainsString('data-vforms-track="1"', $source);
    }

    public function test_admin_track_endpoint_skips_non_fill_context(): void
    {
        $path = dirname(__DIR__, 2) . '/src/Http/Controllers/FormRuntimeController.php';
        $source = (string) file_get_contents($path);

        $this->assertStringContainsString("skipped' => 'admin_non_fill'", $source);
        $this->assertStringContainsString("\$context !== 'fill'", $source);
    }

    public function test_analytics_tracker_dedupes_session_view_events(): void
    {
        $path = dirname(__DIR__, 2) . '/src/Support/AnalyticsTracker.php';
        $source = (string) file_get_contents($path);

        $this->assertStringContainsString('isDuplicateSessionEvent', $source);
        $this->assertStringContainsString('session_dedupe_hours', $source);
        $this->assertStringContainsString('payload->session', $source);
    }
}
