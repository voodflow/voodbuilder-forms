<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Voodbuilder\Voodbuilder;

/**
 * Optional VoodBuilder page-editor companion.
 *
 * Forms must boot (Filament CRUD + public runtime) without voodflow/voodbuilder.
 * Editor blocks / module registration run only when VoodBuilder is present and
 * standalone mode is off.
 */
final class VoodbuilderIntegration
{
    public static function available(): bool
    {
        return class_exists(Voodbuilder::class);
    }

    public static function enabled(): bool
    {
        if (! self::available()) {
            return false;
        }

        try {
            if ((bool) config('vforms.standalone', false)) {
                return false;
            }

            return (bool) config('vforms.enabled', true);
        } catch (\Throwable) {
            return false;
        }
    }
}
