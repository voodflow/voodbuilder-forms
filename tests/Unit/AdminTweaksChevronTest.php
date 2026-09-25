<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AdminTweaksChevronTest extends TestCase
{
    public function test_admin_tweaks_force_visible_expand_chevron(): void
    {
        $path = dirname(__DIR__, 2) . '/resources/views/filament/admin-tweaks.blade.php';
        $this->assertFileExists($path);
        $src = (string) file_get_contents($path);

        $this->assertStringContainsString('data-vforms-admin-tweaks', $src);
        $this->assertStringContainsString('fi-fo-repeater-item-header-expand-action', $src);
        $this->assertStringContainsString('fi-fo-builder-item-header-expand-action', $src);
        $this->assertStringContainsString('opacity: 1 !important', $src);
        $this->assertStringContainsString('overflow: visible !important', $src);
        $this->assertStringContainsString('width: 2rem !important', $src);
    }
}
