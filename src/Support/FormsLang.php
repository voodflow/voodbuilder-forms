<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Translation helper with hard fallbacks.
 *
 * Filament Livewire requests can race Spatie lang registration and briefly
 * resolve package keys as missing; never show raw "package::key" in the UI.
 *
 * For form-bound chrome, wrap with {@see withLocale()} so copy follows the
 * form language (missing locales fall back to English, then $fallback).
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

            $translator = app('translator');
            $current = $translator->getLocale();

            foreach (array_values(array_unique(array_filter([$current, 'en']))) as $try) {
                $line = trans('vforms::forms.' . $key, $replace, $try);
                if (is_string($line) && $line !== '' && $line !== 'vforms::forms.' . $key) {
                    return $line;
                }
            }
        } catch (\Throwable) {
            return self::applyReplace($fallback, $replace);
        }

        return self::applyReplace($fallback, $replace);
    }

    /**
     * Run $callback with translator locale = form locale when available, else English.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function withLocale(?string $locale, callable $callback): mixed
    {
        if (! app()->bound('translator')) {
            return $callback();
        }

        $translator = app('translator');
        $previous = $translator->getLocale();
        $target = 'en';

        if (is_string($locale) && $locale !== '') {
            $langDir = dirname(__DIR__, 2) . '/resources/lang/' . $locale;
            $target = is_dir($langDir) ? $locale : 'en';
        }

        try {
            $translator->setLocale($target);

            return $callback();
        } finally {
            $translator->setLocale($previous);
        }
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
            $search[] = ':' . $key;
            $values[] = (string) ($value ?? '');
        }

        return str_replace($search, $values, $line);
    }
}
