<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support\Editor;

use Voodflow\Voodbuilder\Voodbuilder;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Support\FormEmbedHtml;

/**
 * Registers GrapesJS sidebar blocks for managed forms.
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

        $blockLabel = trans()->has('voodbuilder-forms::forms.editor.block_label')
            ? __('voodbuilder-forms::forms.editor.block_label')
            : 'Managed form';

        // Generic tile: visible instructions (not an empty div).
        Voodbuilder::editorBlock(
            id: 'voodbuilder-managed-form',
            label: $blockLabel,
            category: 'Forms',
            content: FormEmbedHtml::placeholder(),
            attributes: [
                'title' => $blockLabel,
                'data-voodbuilder-forms-block' => 'managed-placeholder',
            ],
        );

        try {
            BuilderForm::query()
                ->where('enabled', true)
                ->orderBy('name')
                ->limit(50)
                ->get()
                ->filter(fn (BuilderForm $form): bool => $form->availableInEditor())
                ->each(function (BuilderForm $form) use ($blockLabel): void {
                    Voodbuilder::editorBlock(
                        id: 'voodbuilder-form-'.$form->getKey(),
                        label: $form->name,
                        category: 'Forms',
                        content: FormEmbedHtml::forForm($form, forEditor: true),
                        attributes: [
                            'title' => $form->name !== '' ? $form->name : $blockLabel,
                            'data-voodbuilder-forms-block' => 'managed',
                            'data-voodbuilder-form-id' => (string) $form->getKey(),
                        ],
                    );
                });
        } catch (\Throwable) {
            // Migrations may not have run yet during package discovery.
        }
    }
}
