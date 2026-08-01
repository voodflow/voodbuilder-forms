<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

/**
 * GrapesJS editor labels owned by the Forms Filament plugin.
 */
final class VoodbuilderFormsEditorLabels
{
    /**
     * @return array<string, mixed>
     */
    public static function grapesJsLabels(): array
    {
        return [
            'formsTitle' => __('voodbuilder-forms::forms.editor.title'),
            'formsHint' => __('voodbuilder-forms::forms.editor.hint'),
            'formsEmpty' => __('voodbuilder-forms::forms.editor.empty'),
            'formsPlaceholder' => __('voodbuilder-forms::forms.editor.placeholder'),
            'formsBlockLabel' => __('voodbuilder-forms::forms.editor.block_label'),
        ];
    }
}
