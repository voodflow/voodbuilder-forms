<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Page-editor labels owned by the Vforms Filament plugin.
 */
final class VformsEditorLabels
{
    /**
     * @return array<string, mixed>
     */
    public static function editorLabels(): array
    {
        return [
            'formsTitle' => __('vforms::forms.editor.title'),
            'formsHint' => __('vforms::forms.editor.hint'),
            'formsEmpty' => __('vforms::forms.editor.empty'),
            'formsPlaceholder' => __('vforms::forms.editor.placeholder'),
            'formsBlockLabel' => __('vforms::forms.editor.block_label'),
        ];
    }
}
