<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Models\Form;

/**
 * Public HTML URLs for standalone view / iframe embed.
 */
final class FormPublicUrls
{
    public static function view(Form $form): string
    {
        return self::url($form, 'view');
    }

    public static function embed(Form $form): string
    {
        return self::url($form, 'embed');
    }

    /**
     * Copy-paste iframe markup for partner sites.
     * Escape once when rendering into admin HTML; do not pre-escape the whole tag.
     */
    public static function iframeSnippet(Form $form): string
    {
        $src = htmlspecialchars(self::embed($form), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $title = htmlspecialchars((string) $form->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<iframe src="'.$src.'" title="'.$title.'" style="width:100%;min-height:640px;border:0;" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
    }

    private static function url(Form $form, string $suffix): string
    {
        $key = filled($form->slug) ? (string) $form->slug : (string) $form->getKey();
        $prefix = trim((string) config('vforms.runtime.route_prefix', 'forms'), '/');

        return url($prefix.'/'.$key.'/'.$suffix);
    }
}
