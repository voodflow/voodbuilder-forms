<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Editor;

use Voodflow\Voodbuilder\Voodbuilder;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormEmbedHtml;
use Voodflow\Vforms\Support\FormTranslationGroupQuery;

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
                ->filter(fn (Form $form): bool => $form->availableInEditor())
                ->each(function (Form $form) use ($blockLabel): void {
                    Voodbuilder::editorBlock(
                        id: 'voodbuilder-form-'.$form->getKey(),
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
}
