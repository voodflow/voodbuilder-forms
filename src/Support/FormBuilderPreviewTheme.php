<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Site theme tokens for the Filament Builder live preview.
 *
 * Uses VoodBuilder ThemePalette when available so the preview matches
 * public page colors instead of Filament's default blue.
 */
final class FormBuilderPreviewTheme
{
    private const FALLBACK_BRAND = '#3451b2';

    private const FALLBACK_BRAND_2 = '#3a5ccc';

    /**
     * @return array<string, string>
     */
    public static function cssVars(bool $dark = false): array
    {
        $mode = self::resolvedPaletteMode($dark);
        $brand = is_string($mode['primary'] ?? null) && $mode['primary'] !== ''
            ? (string) $mode['primary']
            : self::FALLBACK_BRAND;
        $brand2 = is_string($mode['secondary'] ?? null) && $mode['secondary'] !== ''
            ? (string) $mode['secondary']
            : ($dark
                ? FormPublicTheme::mixToward($brand, '#ffffff', 0.12)
                : self::FALLBACK_BRAND_2);

        if ($brand2 === self::FALLBACK_BRAND_2 && $brand !== self::FALLBACK_BRAND) {
            $brand2 = FormPublicTheme::mixToward($brand, $dark ? '#ffffff' : '#000000', 0.12);
        }

        $vars = FormPublicTheme::palette($dark, $brand, $brand2);

        if (is_string($mode['body_bg'] ?? null) && $mode['body_bg'] !== '') {
            $bodyBg = (string) $mode['body_bg'];
            $vars['--color-vp-bg'] = $bodyBg;
            $vars['--color-vp-bg-alt'] = $dark
                ? "color-mix(in srgb, {$bodyBg} 88%, #ffffff)"
                : "color-mix(in srgb, {$bodyBg} 94%, #000000)";
            $vars['--color-vp-bg-elv'] = $bodyBg;
        }

        if (is_string($mode['text'] ?? null) && $mode['text'] !== '') {
            $text = (string) $mode['text'];
            $mixBase = is_string($mode['body_bg'] ?? null) && $mode['body_bg'] !== ''
                ? (string) $mode['body_bg']
                : ($dark ? '#1b1b1f' : '#ffffff');
            $vars['--color-vp-text-1'] = $text;
            $vars['--color-vp-text-2'] = "color-mix(in srgb, {$text} 72%, {$mixBase})";
            $vars['--color-vp-text-3'] = "color-mix(in srgb, {$text} 52%, {$mixBase})";
        }

        return $vars;
    }

    /**
     * @return array<string, string|int|null>
     */
    private static function resolvedPaletteMode(bool $dark): array
    {
        $themePalette = 'Voodflow\\Voodbuilder\\Support\\ThemePalette';
        $subThemeResolver = 'Voodflow\\Voodbuilder\\Support\\SubThemeResolver';
        $settings = 'Voodflow\\Voodbuilder\\Models\\VoodbuilderSettings';

        if (! class_exists($themePalette) || ! class_exists($subThemeResolver) || ! class_exists($settings)) {
            return [];
        }

        try {
            if (! function_exists('app') || ! app()->bound('config')) {
                return [];
            }

            /** @var class-string $subThemeResolver */
            $themeId = $subThemeResolver::siteDefault();
            $key = $dark ? 'dark' : 'light';

            $merged = [];

            /** @var class-string $themePalette */
            $bundled = $themePalette::paletteFromBundledCss($themeId);
            if (is_array($bundled[$key] ?? null)) {
                $merged = $bundled[$key];
            }

            /** @var class-string $settings */
            $rawColors = $settings::get('sub_theme_colors', []);
            $colors = $themePalette::normalize(is_array($rawColors) ? $rawColors : []);
            $adminMode = is_array($colors[$themeId][$key] ?? null) ? $colors[$themeId][$key] : [];

            foreach ($adminMode as $name => $value) {
                if (is_string($value) && $value !== '') {
                    $merged[$name] = $value;
                }
            }

            return $merged;
        } catch (\Throwable) {
            return [];
        }
    }
}
