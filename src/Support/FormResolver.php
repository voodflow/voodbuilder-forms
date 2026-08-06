<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Voodflow\Vforms\Models\Form;

/**
 * Resolve public forms by slug/id with locale awareness (translation groups).
 */
final class FormResolver
{
    public static function resolveEnabled(string $key, ?string $locale = null): ?Form
    {
        $key = trim($key);
        if ($key === '' || mb_strlen($key) > 191) {
            return null;
        }

        if (Str::isUuid($key)) {
            $byId = Form::query()->where('enabled', true)->whereKey($key)->first();
            if ($byId instanceof Form) {
                return $byId;
            }
        }

        return self::resolveEnabledBySlug($key, $locale);
    }

    public static function resolveEnabledBySlug(string $slug, ?string $locale = null): ?Form
    {
        $locale = $locale !== null
            ? (FormPublicLocale::sanitize($locale) ?? FormPublicLocale::default())
            : FormPublicLocale::default();

        $candidates = Form::query()
            ->where('enabled', true)
            ->where('slug', $slug)
            ->orderBy('locale')
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $exact = $candidates->first(fn (Form $form): bool => $form->locale === $locale);
        if ($exact instanceof Form) {
            return $exact;
        }

        // Same group may use a different slug per locale — try group siblings by preferred locale.
        foreach ($candidates as $candidate) {
            $sibling = $candidate->translationFor($locale);
            if ($sibling instanceof Form && $sibling->enabled) {
                return $sibling;
            }
        }

        $default = $candidates->first(
            fn (Form $form): bool => $form->locale === FormPublicLocale::default(),
        );

        return $default instanceof Form ? $default : $candidates->first();
    }

    public static function resolveEnabledFromRequest(string $key, Request $request): ?Form
    {
        return self::resolveEnabled($key, FormPublicLocale::fromRequest($request));
    }
}
