<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Translation helper with hard fallbacks.
 *
 * Filament Livewire requests can race Spatie lang registration and briefly
 * resolve package keys as missing; never show raw "package::key" in the UI.
 */
final class FormsLang
{
    /**
     * @param  array<string, scalar|null>  $replace
     */
    public static function get(string $key, string $fallback, array $replace = []): string
    {
        try {
            if (! function_exists('__') || ! app()->bound('translator')) {
                return self::applyReplace($fallback, $replace);
            }

            $line = __('vforms::forms.'.$key, $replace);
        } catch (\Throwable) {
            return self::applyReplace($fallback, $replace);
        }

        if (! is_string($line) || $line === '' || $line === 'vforms::forms.'.$key) {
            return self::applyReplace($fallback, $replace);
        }

        return $line;
    }

    /**
     * @param  array<string, scalar|null>  $replace
     */
    private static function applyReplace(string $line, array $replace): string
    {
        if ($replace === []) {
            return $line;
        }

        $search = [];
        $values = [];
        foreach ($replace as $key => $value) {
            $search[] = ':'.$key;
            $values[] = (string) ($value ?? '');
        }

        return str_replace($search, $values, $line);
    }
}
