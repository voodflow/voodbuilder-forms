<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

use Voodflow\VoodbuilderForms\Models\BuilderForm;

/**
 * Builds embed HTML for pages / elements / popups / GrapesJS blocks.
 *
 * Embeds the live field markup from {@see FormRenderer} so the canvas and
 * published page show the same structure (labels, widths, help text).
 */
final class FormEmbedHtml
{
    public static function forForm(BuilderForm $form, bool $forEditor = true): string
    {
        return self::wrap(
            formId: (string) $form->getKey(),
            formSlug: $form->slug,
            innerHtml: app(FormRenderer::class)->render($form, forEditor: $forEditor),
        );
    }

    public static function forFormId(string $formId, ?string $formSlug = null, ?string $formName = null): string
    {
        $form = BuilderForm::query()
            ->where('id', $formId)
            ->orWhere('slug', $formId)
            ->first();

        if ($form instanceof BuilderForm) {
            return self::forForm($form, forEditor: true);
        }

        $name = $formName !== null && $formName !== '' ? $formName : ($formSlug ?: 'Managed form');

        return self::wrap(
            formId: $formId,
            formSlug: $formSlug,
            innerHtml: '<p class="m-0 text-sm text-vp-text-2">'.e('Form “'.$name.'” not found or disabled.').'</p>',
        );
    }

    /**
     * Placeholder tile when no concrete form is selected yet.
     */
    public static function placeholder(): string
    {
        return <<<'HTML'
<section class="voodbuilder-editor-section vb-managed-form-section w-full py-10" data-voodbuilder-managed-form="" data-voodbuilder-forms-block="managed-placeholder">
  <div class="voodbuilder-editor-container container mx-auto px-6">
    <div class="vb-managed-form rounded-xl border border-dashed border-vp-divider bg-vp-bg-alt px-6 py-10 text-center" data-voodbuilder-form-mount="">
      <p class="vb-managed-form__title m-0 text-base font-semibold text-vp-text-1">Managed form</p>
      <p class="vb-managed-form__hint m-0 mt-2 text-sm text-vp-text-2">Create a form in Forms admin, then drag that named form block here. Layout (columns, help text) is configured on each field in admin.</p>
    </div>
  </div>
</section>
HTML;
    }

    private static function wrap(string $formId, ?string $formSlug, string $innerHtml): string
    {
        $safeId = e($formId);
        $slugAttr = $formSlug !== null && $formSlug !== ''
            ? ' data-voodbuilder-form-slug="'.e($formSlug).'"'
            : '';
        $action = e(url(trim((string) config('voodbuilder-forms.runtime.route_prefix', 'forms'), '/').'/'.$formId.'/submit'));

        // No <script> here: EditorCustomCodeSanitizer strips scripts on save.
        // Runtime JS is injected on public pages via View composer (see ServiceProvider).
        return <<<HTML
<section class="voodbuilder-editor-section vb-managed-form-section w-full py-10" data-voodbuilder-managed-form="{$safeId}"{$slugAttr} data-voodbuilder-form-action="{$action}" data-voodbuilder-forms-block="managed">
  <div class="voodbuilder-editor-container container mx-auto max-w-3xl px-6">
    <div class="vb-managed-form" data-voodbuilder-form-mount="{$safeId}">
{$innerHtml}
    </div>
  </div>
</section>
HTML;
    }
}
