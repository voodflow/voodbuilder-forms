<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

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
        return class_exists(\Voodflow\Voodflow\Voodflow::class);
    }

    public static function enabled(): bool
    {
        if (! self::available()) {
            return false;
        }

        try {
            return (bool) config('voodbuilder-forms.voodflow.enabled', true)
                && (bool) config('voodbuilder-forms.enabled', true);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function nodesPath(): string
    {
        return dirname(__DIR__).'/Nodes';
    }
}
