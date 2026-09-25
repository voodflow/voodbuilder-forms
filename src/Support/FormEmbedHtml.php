<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Models\Form;

/**
 * Builds embed HTML for pages / elements / popups / page editor blocks.
 *
 * Embeds the live field markup from {@see FormRenderer} so the canvas and
 * published page show the same structure (labels, widths, help text).
 */
final class FormEmbedHtml
{
    public static function forForm(Form $form, bool $forEditor = true): string
    {
        return self::wrap(
            formId: (string) $form->getKey(),
            formSlug: $form->slug,
            innerHtml: app(FormRenderer::class)->render($form, forEditor: $forEditor),
        );
    }

    public static function forFormId(string $formId, ?string $formSlug = null, ?string $formName = null): string
    {
        $form = Form::query()
            ->where('id', $formId)
            ->orWhere('slug', $formId)
            ->first();

        if ($form instanceof Form) {
            return self::forForm($form, forEditor: true);
        }

        $name = $formName !== null && $formName !== '' ? $formName : ($formSlug ?: 'Managed form');

        return self::wrap(
            formId: $formId,
            formSlug: $formSlug,
            innerHtml: '<p class="m-0 text-sm text-gray-600">' . e('Form “' . $name . '” not found or disabled.') . '</p>',
        );
    }

    /**
     * Placeholder tile when no concrete form is selected yet.
     */
    public static function placeholder(): string
    {
        return <<<'HTML'
<section class="voodbuilder-editor-section vforms-managed-form-section w-full" data-vforms-managed-form="" data-vforms-form-mount="" data-vforms-block="managed-placeholder">
  <div class="voodbuilder-editor-container w-full px-5 py-24" data-voodbuilder-layout="container" data-voodbuilder-role="content">
    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center">
      <p class="m-0 text-base font-semibold text-slate-900">Managed form</p>
      <p class="m-0 mt-2 text-sm text-slate-600">Create a form in Forms admin, then drag that named form block here. Fields and layout come from the form schema — not from Grapes layers.</p>
    </div>
  </div>
</section>
HTML;
    }

    private static function wrap(string $formId, ?string $formSlug, string $innerHtml): string
    {
        $safeId = e($formId);
        $slugAttr = $formSlug !== null && $formSlug !== ''
            ? ' data-vforms-form-slug="' . e($formSlug) . '"'
            : '';
        $action = e(url(trim((string) config('vforms.runtime.route_prefix', 'forms'), '/') . '/' . $formId . '/submit'));

        // Section + content container so the editor content-width toolbar can box the form
        // (full → normal → custom) without creating an empty orphan sibling.
        // No <script> here: EditorCustomCodeSanitizer strips scripts on save.
        return <<<HTML
<section class="voodbuilder-editor-section vforms-managed-form-section w-full" data-vforms-managed-form="{$safeId}"{$slugAttr} data-vforms-form-action="{$action}" data-vforms-form-mount="{$safeId}" data-vforms-source="voodbuilder" data-vforms-block="managed">
  <div class="voodbuilder-editor-container w-full px-5 py-24" data-voodbuilder-layout="container" data-voodbuilder-role="content">
{$innerHtml}
  </div>
</section>
HTML;
    }
}
