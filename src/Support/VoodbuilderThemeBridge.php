<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Optional VoodBuilder theme bridge — owned by vforms, not by voodbuilder.
 *
 * When VoodBuilder is present, vforms injects chrome + bridge CSS on public
 * layouts and registers canvas stylesheet URLs. Standalone hosts never load this.
 *
 * Bridge CSS lives outside saved page HTML so Grapes/LightningCSS cannot expand
 * `var(...)!important` into empty longhands stored in page CSS.
 */
final class VoodbuilderThemeBridge
{
    public static function bridgeCssPath(): string
    {
        return dirname(__DIR__, 2) . '/resources/css/voodbuilder-bridge.css';
    }

    public static function bridgeCss(): string
    {
        $path = self::bridgeCssPath();
        if (! is_file($path)) {
            return '';
        }

        return trim((string) file_get_contents($path));
    }

    public static function bridgeStyleTag(): string
    {
        $css = self::bridgeCss();
        if ($css === '') {
            return '';
        }

        return '<style data-vforms-voodbuilder-bridge>' . $css . '</style>';
    }

    /**
     * Early &lt;head&gt; tags for public VoodBuilder layouts (chrome + bridge).
     * FormChromeCss already embeds stepper rules.
     */
    public static function headTags(): string
    {
        return FormChromeCss::styleTag() . self::bridgeStyleTag();
    }

    /**
     * Root-relative URLs for Grapes canvasStyles (same-origin, port-safe).
     * Call {@see ensurePublishedAssets()} before relying on these paths.
     *
     * @return list<string>
     */
    public static function canvasStyleUrls(): array
    {
        return [
            '/vendor/vforms/form-chrome.css',
            '/vendor/vforms/voodbuilder-bridge.css',
        ];
    }

    /**
     * Copy CSS into public/vendor/vforms so canvas &lt;link&gt; tags resolve.
     */
    public static function ensurePublishedAssets(): void
    {
        $dir = public_path('vendor/vforms');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $map = [
            $dir . '/voodbuilder-bridge.css' => self::bridgeCss(),
            $dir . '/form-chrome.css' => self::chromeCssWithoutStyleTags(),
        ];

        foreach ($map as $target => $contents) {
            if ($contents === '') {
                continue;
            }
            if (! is_file($target) || (string) file_get_contents($target) !== $contents) {
                file_put_contents($target, $contents);
            }
        }
    }

    private static function chromeCssWithoutStyleTags(): string
    {
        $tag = FormChromeCss::styleTag();
        $css = preg_replace('#^<style[^>]*>#', '', $tag) ?? $tag;
        $css = preg_replace('#</style>$#', '', trim($css)) ?? $css;

        return trim($css);
    }
}
