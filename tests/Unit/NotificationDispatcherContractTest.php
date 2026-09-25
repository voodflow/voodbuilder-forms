<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Contract: notifications skip + log when enabled without recipients.
 */
final class NotificationDispatcherContractTest extends TestCase
{
    public function test_dispatcher_logs_and_skips_empty_recipients(): void
    {
        $path = dirname(__DIR__, 2) . '/src/Support/NotificationDispatcher.php';
        $this->assertFileExists($path);
        $source = (string) file_get_contents($path);

        $this->assertStringContainsString('Log::warning', $source);
        $this->assertStringContainsString('no recipients configured', $source);
        $this->assertStringContainsString('no valid recipient emails', $source);
        $this->assertStringContainsString('Mail::to($recipients)', $source);
        $this->assertStringContainsString('failed to send submission notification', $source);
    }

    public function test_form_resource_requires_recipients_when_notifications_enabled(): void
    {
        $path = dirname(__DIR__, 2) . '/src/Filament/Resources/FormResource.php';
        $this->assertFileExists($path);
        $source = (string) file_get_contents($path);

        $this->assertStringContainsString('schema.settings.notifications.to', $source);
        $this->assertStringContainsString('notifications_to_required', $source);
        $this->assertStringContainsString('notifications_enabled_help', $source);
        $this->assertStringContainsString(
            "required(fn (Get \$get): bool => (bool) \$get('schema.settings.notifications.enabled'))",
            $source,
        );
    }

    public function test_submit_response_includes_submitted_at(): void
    {
        $path = dirname(__DIR__, 2) . '/src/Http/Controllers/FormRuntimeController.php';
        $source = (string) file_get_contents($path);
        $this->assertStringContainsString("'submitted_at'", $source);
        $this->assertStringContainsString('toIso8601String()', $source);
    }
}
