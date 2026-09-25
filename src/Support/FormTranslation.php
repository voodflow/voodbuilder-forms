<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Support\Str;
use Voodflow\Vforms\Models\Form;

/**
 * Create linked locale copies of a form (Pages translation pattern).
 */
final class FormTranslation
{
    /**
     * @return array<string, string> locale => label
     */
    public static function availableTargetLocales(Form $form): array
    {
        $existing = self::existingLocales($form);

        return collect(FormPublicLocale::options())
            ->reject(fn (string $label, string $code): bool => $code === $form->locale || in_array($code, $existing, true))
            ->all();
    }

    /** @return list<string> */
    public static function existingLocales(Form $form): array
    {
        self::ensureTranslationGroup($form);

        return Form::query()
            ->where('translation_group_id', $form->translation_group_id)
            ->whereKeyNot($form->getKey())
            ->pluck('locale')
            ->all();
    }

    public static function createFrom(Form $source, string $targetLocale): Form
    {
        $targetLocale = FormPublicLocale::canonicalize($targetLocale);

        if (! FormPublicLocale::isValid($targetLocale)) {
            throw new \InvalidArgumentException("Unsupported locale [{$targetLocale}].");
        }

        if ($targetLocale === $source->locale) {
            throw new \InvalidArgumentException('Target locale must differ from the source form.');
        }

        self::ensureTranslationGroup($source);

        if (Form::query()
            ->where('translation_group_id', $source->translation_group_id)
            ->where('locale', $targetLocale)
            ->exists()) {
            throw new \InvalidArgumentException("A translation for [{$targetLocale}] already exists.");
        }

        $translation = $source->replicate([
            'slug',
        ]);

        $slug = self::uniqueSlugForLocale((string) $source->slug, $targetLocale);

        $translation->fill([
            'locale' => $targetLocale,
            'slug' => $slug,
            'name' => $source->name,
            'enabled' => false,
            'translation_group_id' => $source->translation_group_id,
        ]);

        $translation->save();

        return $translation->refresh();
    }

    public static function ensureTranslationGroup(Form $form): void
    {
        if (filled($form->translation_group_id)) {
            return;
        }

        $form->forceFill([
            'translation_group_id' => (string) Str::uuid(),
        ])->saveQuietly();
    }

    public static function localizationEnabled(): bool
    {
        return count(FormPublicLocale::codes()) > 1;
    }

    /**
     * Keep editor/admin visibility flags aligned across locale siblings.
     *
     * Public runtime requires available_in_editor; a locale copy left "off"
     * while another is "on" produces a visible but non-functional embed.
     */
    public static function syncAccessSettingsToSiblings(Form $form): void
    {
        if (blank($form->translation_group_id)) {
            return;
        }

        $settings = $form->settings();
        $availableInEditor = (bool) ($settings['available_in_editor'] ?? true);
        $fillableInAdmin = (bool) ($settings['fillable_in_admin'] ?? false);

        Form::query()
            ->where('translation_group_id', $form->translation_group_id)
            ->whereKeyNot($form->getKey())
            ->get()
            ->each(function (Form $sibling) use ($availableInEditor, $fillableInAdmin): void {
                $schema = $sibling->schema;
                if (! is_array($schema)) {
                    $schema = [];
                }
                if (! isset($schema['settings']) || ! is_array($schema['settings'])) {
                    $schema['settings'] = [];
                }

                $currentEditor = (bool) ($schema['settings']['available_in_editor'] ?? true);
                $currentAdmin = (bool) ($schema['settings']['fillable_in_admin'] ?? false);

                if ($currentEditor === $availableInEditor && $currentAdmin === $fillableInAdmin) {
                    return;
                }

                $schema['settings']['available_in_editor'] = $availableInEditor;
                $schema['settings']['fillable_in_admin'] = $fillableInAdmin;
                $sibling->schema = $schema;
                $sibling->saveQuietly();
            });
    }

    /**
     * Prefer keeping the same slug when free for the target locale; otherwise suffix.
     */
    protected static function uniqueSlugForLocale(string $baseSlug, string $locale): string
    {
        $slug = filled($baseSlug) ? $baseSlug : 'form';

        if (! Form::query()->where('slug', $slug)->where('locale', $locale)->exists()) {
            return $slug;
        }

        $candidate = $slug . '-' . $locale;
        if (! Form::query()->where('slug', $candidate)->where('locale', $locale)->exists()) {
            return $candidate;
        }

        $i = 2;
        while (Form::query()->where('slug', $candidate . '-' . $i)->where('locale', $locale)->exists()) {
            $i++;
        }

        return $candidate . '-' . $i;
    }
}
