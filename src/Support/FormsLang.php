<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

/**
 * Translation helper with hard fallbacks.
 *
 * Filament Livewire requests can race Spatie lang registration and briefly
 * resolve package keys as missing; never show raw "package::key" in the UI.
 */
final class FormsLang
{
    public static function get(string $key, string $fallback): string
    {
        $line = __('voodbuilder-forms::forms.'.$key);

        if (! is_string($line) || $line === '' || $line === 'voodbuilder-forms::forms.'.$key) {
            return $fallback;
        }

        return $line;
    }
}
