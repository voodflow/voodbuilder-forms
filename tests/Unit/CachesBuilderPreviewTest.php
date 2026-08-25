<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Voodflow\Vforms\Filament\Resources\FormResource\Pages\CachesBuilderPreview;

final class CachesBuilderPreviewTest extends TestCase
{
    public function test_does_not_store_preview_html_in_livewire_public_state(): void
    {
        $reflection = new ReflectionClass(CachesBuilderPreview::class);

        $this->assertFalse(
            $reflection->hasProperty('vformsPreviewHtml'),
            'Preview HTML must not be a Livewire public property (bloats every Save request).',
        );
    }
}
