<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Editor;

use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormEmbedHtml;
use Voodflow\Vforms\Support\FormPublicLocale;
use Voodflow\Vforms\Support\FormTranslationGroupQuery;
use Voodflow\Voodbuilder\Voodbuilder;

/**
 * Registers page-editor sidebar blocks for managed forms.
 *
 * Called only when VoodBuilder is present — Forms never patches core files.
 */
final class FormsEditorBlocks
{
    public static function register(): void
    {
        if (! class_exists(Voodbuilder::class)) {
            return;
        }

        $blockLabel = trans()->has('vforms::forms.editor.block_label')
            ? __('vforms::forms.editor.block_label')
            : 'Managed form';

        // Generic tile: visible instructions (not an empty div).
        Voodbuilder::editorBlock(
            id: 'voodbuilder-managed-form',
            label: $blockLabel,
            category: 'Forms',
            content: FormEmbedHtml::placeholder(),
            attributes: [
                'title' => $blockLabel,
                'data-vforms-block' => 'managed-placeholder',
            ],
        );

        try {
            FormTranslationGroupQuery::canonicalOnly(
                Form::query()->where('enabled', true)
            )
                ->orderBy('name')
                ->limit(50)
                ->get()
                ->map(fn (Form $form): Form => self::preferLocaleForm($form))
                ->filter(fn (Form $form): bool => $form->enabled && $form->availableInEditor())
                ->each(function (Form $form) use ($blockLabel): void {
                    Voodbuilder::editorBlock(
                        id: 'voodbuilder-form-' . $form->getKey(),
                        label: $form->name,
                        category: 'Forms',
                        content: FormEmbedHtml::forForm($form, forEditor: true),
                        attributes: [
                            'title' => $form->name !== '' ? $form->name : $blockLabel,
                            'data-vforms-block' => 'managed',
                            'data-vforms-form-id' => (string) $form->getKey(),
                        ],
                    );
                });
        } catch (\Throwable) {
            // Migrations may not have run yet during package discovery.
        }
    }

    /**
     * Prefer the translation matching the current locale so Italian pages
     * embed the Italian form (and its public runtime) instead of the canonical EN row.
     */
    private static function preferLocaleForm(Form $canonical): Form
    {
        $locale = FormPublicLocale::sanitize(app()->getLocale()) ?? FormPublicLocale::default();
        $localized = $canonical->translationFor($locale);

        if ($localized instanceof Form && $localized->enabled && $localized->availableInEditor()) {
            return $localized;
        }

        if ($canonical->availableInEditor()) {
            return $canonical;
        }

        foreach ($canonical->translations as $sibling) {
            if ($sibling->enabled && $sibling->availableInEditor()) {
                return $sibling;
            }
        }

        return $canonical;
    }
}
