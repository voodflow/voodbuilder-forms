<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Http\Request;

/**
 * Colors for standalone /forms/{slug}/view and /embed pages.
 *
 * Site (VoodBuilder) pages use host ThemePalette + theme.css — this helper is
 * only for the minimal public shell, which has no host Tailwind/theme loaded.
 *
 * Query (embed-friendly):
 *   theme=light|dark|auto   (auto = prefers-color-scheme; default light)
 *   brand=#RRGGBB           primary brand (optional)
 *   brand2=#RRGGBB          secondary / button brand (optional; defaults from brand)
 */
final class FormPublicTheme
{
    /**
     * @return array{
     *     mode: 'light'|'dark'|'auto',
     *     html_class: string,
     *     color_scheme: string,
     *     css_vars: array<string, string>,
     *     css_vars_dark: array<string, string>
     * }
     */
    public static function fromRequest(Request $request): array
    {
        $mode = self::normalizeMode($request->query('theme'));
        $brand = self::sanitizeHex($request->query('brand')) ?? '#3451b2';
        $brand2 = self::sanitizeHex($request->query('brand2')) ?? self::mixToward($brand, '#000000', 0.12);

        $light = self::palette(dark: false, brand: $brand, brand2: $brand2);
        $dark = self::palette(dark: true, brand: $brand, brand2: $brand2);

        return [
            'mode' => $mode,
            'html_class' => $mode === 'dark' ? 'dark' : '',
            'color_scheme' => match ($mode) {
                'dark' => 'dark',
                'auto' => 'light dark',
                default => 'light',
            },
            'css_vars' => $light,
            'css_vars_dark' => $dark,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function palette(bool $dark, string $brand, string $brand2): array
    {
        if ($dark) {
            $bg = '#1b1b1f';
            $bgAlt = '#161618';
            $bgElv = '#202127';
            $text = '#dfdfd6';
            $text2 = '#98989f';
            $text3 = '#6a6a71';
            $divider = '#2e2e32';
            // Slightly lighter brand on dark surfaces for contrast.
            $brandStrong = self::mixToward($brand, '#ffffff', 0.22);
            $brandSoft = self::mixToward($brand2, '#ffffff', 0.12);
        } else {
            $bg = '#f8fafc';
            $bgAlt = '#f1f5f9';
            $bgElv = '#ffffff';
            $text = '#0f172a';
            $text2 = '#475569';
            $text3 = '#64748b';
            $divider = '#e2e8f0';
            $brandStrong = $brand;
            $brandSoft = $brand2;
        }

        return [
            '--color-vp-brand-1' => $brandStrong,
            '--color-vp-brand-2' => $brandSoft,
            '--color-vp-brand-3' => $brandSoft,
            '--color-vp-bg' => $bg,
            '--color-vp-bg-alt' => $bgAlt,
            '--color-vp-bg-elv' => $bgElv,
            '--color-vp-text-1' => $text,
            '--color-vp-text-2' => $text2,
            '--color-vp-text-3' => $text3,
            '--color-vp-divider' => $divider,
            '--color-vp-gray-soft' => $dark
                ? 'rgba(255, 255, 255, 0.08)'
                : 'rgba(15, 23, 42, 0.06)',
        ];
    }

    public static function normalizeMode(mixed $raw): string
    {
        $mode = strtolower(trim((string) $raw));

        return in_array($mode, ['light', 'dark', 'auto'], true) ? $mode : 'light';
    }

    public static function sanitizeHex(mixed $raw): ?string
    {
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $color = strtolower(trim($raw));
        if ($color[0] !== '#') {
            $color = '#' . $color;
        }

        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $color) !== 1) {
            return null;
        }

        if (strlen($color) === 4) {
            $r = $color[1];
            $g = $color[2];
            $b = $color[3];

            return '#' . $r . $r . $g . $g . $b . $b;
        }

        return $color;
    }

    /**
     * Simple sRGB mix toward $toward by $amount (0–1). No dependency on ThemePalette.
     */
    public static function mixToward(string $hex, string $toward, float $amount): string
    {
        $amount = max(0.0, min(1.0, $amount));
        $a = self::hexToRgb($hex);
        $b = self::hexToRgb($toward);
        if ($a === null || $b === null) {
            return $hex;
        }

        $r = (int) round($a[0] + ($b[0] - $a[0]) * $amount);
        $g = (int) round($a[1] + ($b[1] - $a[1]) * $amount);
        $bl = (int) round($a[2] + ($b[2] - $a[2]) * $amount);

        return sprintf('#%02x%02x%02x', $r, $g, $bl);
    }

    /**
     * @return array{0: int, 1: int, 2: int}|null
     */
    private static function hexToRgb(string $hex): ?array
    {
        $hex = self::sanitizeHex($hex);
        if ($hex === null) {
            return null;
        }

        return [
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        ];
    }

    /**
     * @param  array{
     *     mode: string,
     *     html_class: string,
     *     color_scheme: string,
     *     css_vars: array<string, string>,
     *     css_vars_dark: array<string, string>
     * }  $theme
     */
    public static function styleBlock(array $theme): string
    {
        $lightDecls = self::decls($theme['css_vars']);
        $darkDecls = self::decls($theme['css_vars_dark']);

        return match ($theme['mode']) {
            'dark' => ':root{' . $darkDecls . '}',
            'auto' => ':root{' . $lightDecls . '}@media (prefers-color-scheme: dark){:root{' . $darkDecls . '}}',
            default => ':root{' . $lightDecls . '}',
        };
    }

    /**
     * @param  array<string, string>  $vars
     */
    private static function decls(array $vars): string
    {
        $parts = [];
        foreach ($vars as $name => $value) {
            $parts[] = $name . ':' . $value;
        }

        return implode(';', $parts);
    }
}
