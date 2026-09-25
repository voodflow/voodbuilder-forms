<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormEmbedToken;

/**
 * Public HTML URLs for standalone view / iframe embed.
 */
final class FormPublicUrls
{
    /**
     * @param  array{theme?: string, brand?: string, brand2?: string, lang?: string, locale?: string}  $appearance
     */
    public static function view(Form $form, array $appearance = []): string
    {
        return self::appendLocaleQuery(
            self::appendAppearanceQuery(self::url($form, 'view'), $appearance),
            self::appearanceWithFormLocale($form, $appearance),
        );
    }

    /**
     * @param  array{theme?: string, brand?: string, brand2?: string, lang?: string, locale?: string}  $appearance
     */
    public static function embed(Form $form, ?FormEmbedToken $token = null, array $appearance = []): string
    {
        $url = self::url($form, 'embed');
        if ($token instanceof FormEmbedToken && filled($token->token)) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'embed_token=' . rawurlencode((string) $token->token);
        }

        return self::appendLocaleQuery(
            self::appendAppearanceQuery($url, $appearance),
            self::appearanceWithFormLocale($form, $appearance),
        );
    }

    /**
     * Copy-paste iframe markup for partner sites.
     * Escape once when rendering into admin HTML; do not pre-escape the whole tag.
     *
     * Tip: append ?lang=en (or ?locale=en) — only host-whitelisted locales apply.
     *
     * @param  array{theme?: string, brand?: string, brand2?: string, lang?: string, locale?: string}  $appearance
     */
    public static function iframeSnippet(Form $form, ?FormEmbedToken $token = null, array $appearance = []): string
    {
        $src = htmlspecialchars(self::embed($form, $token, $appearance), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $title = htmlspecialchars((string) $form->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<iframe src="' . $src . '" title="' . $title . '" style="width:100%;min-height:640px;border:0;" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
    }

    /**
     * @param  array{theme?: string, brand?: string, brand2?: string, lang?: string, locale?: string}  $appearance
     */
    public static function appendLocaleQuery(string $url, array $appearance = []): string
    {
        return FormPublicLocale::appendQuery($url, $appearance);
    }

    /**
     * @param  array{theme?: string, brand?: string, brand2?: string}  $appearance
     */
    public static function appendAppearanceQuery(string $url, array $appearance): string
    {
        $query = [];

        if (array_key_exists('theme', $appearance)) {
            $theme = FormPublicTheme::normalizeMode($appearance['theme']);
            if ($theme !== 'light') {
                $query['theme'] = $theme;
            }
        }

        $brand = FormPublicTheme::sanitizeHex($appearance['brand'] ?? null);
        if ($brand !== null) {
            $query['brand'] = $brand;
        }

        $brand2 = FormPublicTheme::sanitizeHex($appearance['brand2'] ?? null);
        if ($brand2 !== null) {
            $query['brand2'] = $brand2;
        }

        if ($query === []) {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
    }

    private static function url(Form $form, string $suffix): string
    {
        $key = filled($form->slug) ? (string) $form->slug : (string) $form->getKey();
        $prefix = trim((string) config('vforms.runtime.route_prefix', 'forms'), '/');

        return url($prefix . '/' . $key . '/' . $suffix);
    }

    /**
     * @param  array{theme?: string, brand?: string, brand2?: string, lang?: string, locale?: string}  $appearance
     * @return array{theme?: string, brand?: string, brand2?: string, lang?: string, locale?: string}
     */
    private static function appearanceWithFormLocale(Form $form, array $appearance): array
    {
        if (isset($appearance['lang']) || isset($appearance['locale'])) {
            return $appearance;
        }

        if (filled($form->locale)) {
            $appearance['lang'] = (string) $form->locale;
        }

        return $appearance;
    }
}
