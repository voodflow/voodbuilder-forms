<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Voodflow\Voodflow;

/**
 * Optional Voodflow workflow integration (plugin nodes under src/Nodes).
 *
 * Forms must boot and run without voodflow/voodflow installed; node classes are
 * only discovered when this integration is enabled and Voodflow is present.
 */
final class VoodflowIntegration
{
    public static function available(): bool
    {
        return class_exists(Voodflow::class);
    }

    public static function enabled(): bool
    {
        if (! self::available()) {
            return false;
        }

        try {
            return (bool) config('vforms.voodflow.enabled', true)
                && (bool) config('vforms.enabled', true);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function nodesPath(): string
    {
        return dirname(__DIR__) . '/Nodes';
    }
}
