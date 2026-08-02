<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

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
        return class_exists(\Voodflow\Voodbuilder\Voodbuilder::class);
    }

    public static function enabled(): bool
    {
        if (! self::available()) {
            return false;
        }

        try {
            if ((bool) config('voodbuilder-forms.standalone', false)) {
                return false;
            }

            return (bool) config('voodbuilder-forms.enabled', true);
        } catch (\Throwable) {
            return false;
        }
    }
}
