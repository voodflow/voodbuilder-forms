<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\Captcha\CaptchaVerifier;
use Voodflow\Vforms\Support\Prefill\FormPrefill;
use Voodflow\Vforms\Support\Rendering\RendererHooks;

/**
 * Renders a managed form as HTML from its schema.
 *
 * Markup uses Tailwind utilities ({@see FormTailwind}) plus semantic `.vforms-*`
 * hooks. {@see FormChromeCss} is injected so Filament Fill forms (and hosts
 * without Tailwind scanning) still show verify/action buttons and checkbox gaps.
 * Works without VoodBuilder / Voodflow.
 */
final class FormRenderer
{
    public function __construct(
        private readonly RendererHooks $hooks,
        private readonly CaptchaVerifier $captcha,
        private readonly FormPrefill $prefill,
    ) {}

    /**
     * @param  array<string, mixed>|null  $schema
     * @param  'public'|'admin'  $channel
     * @param  bool  $nestable  Use a div[role=form] so the markup can live inside another <form> (Filament Builder preview).
     * @param  array<string, mixed>|null  $prefillValues
     */
    public function render(Form $form, ?array $schema = null, bool $forEditor = false, string $channel = 'public', bool $nestable = false, ?array $prefillValues = null): string
    {
        $schema ??= $form->normalizedSchema();
        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : FormSchemaDefaults::settings();
        $fields = is_array($schema['fields'] ?? null) ? array_values($schema['fields']) : [];
        $steps = is_array($schema['steps'] ?? null) ? array_values($schema['steps']) : [];
        $actions = is_array($schema['actions'] ?? null) ? array_values($schema['actions']) : [];
        $navigation = (string) ($settings['navigation'] ?? FormComposableArchitecture::NAV_NONE);
        $stepsStyle = (string) ($settings['steps_style'] ?? FormComposableArchitecture::STEPS_STYLE_PROGRESS);
        if (! array_key_exists($stepsStyle, FormComposableArchitecture::stepsStyleOptions())) {
            $stepsStyle = FormComposableArchitecture::STEPS_STYLE_PROGRESS;
        }

        $prefillValues ??= (! $forEditor && $channel === 'public')
            ? $this->prefill->resolve($form)
            : [];

        $prefixKey = $channel === 'admin' ? 'runtime.admin_route_prefix' : 'runtime.route_prefix';
        $prefixDefault = $channel === 'admin' ? 'forms-admin' : 'forms';
        $prefix = trim((string) config('vforms.' . $prefixKey, $prefixDefault), '/');
        $action = e(url($prefix . '/' . $form->getKey() . '/submit'));
        $formId = e((string) $form->getKey());
        $submitLabel = e((string) ($settings['submit_label'] ?? FormsLang::get('runtime.submit', 'Submit')));
        $backLabel = e(FormsLang::get('runtime.back', 'Back'));
        $continueLabel = e(FormsLang::get('runtime.continue', 'Continue'));
        $navAttr = e($navigation);
        $stepsStyleAttr = e($stepsStyle);
        $channelAttr = e($channel);

        $formContext = $this->hooks->formContext($form, $schema, [
            'for_editor' => $forEditor,
            'channel' => $channel,
            'nestable' => $nestable,
            'prefill' => $prefillValues,
        ]);

        $parts = [];
        // Editor canvas: never embed FormChromeCss in markup — Grapes/LightningCSS
        // expands `background:var(...)!important` into empty longhands stored in
        // page CSS. When VoodBuilder is present, {@see VoodbuilderThemeBridge}
        // injects chrome + bridge as layout/canvas stylesheets instead.
        if (! $forEditor) {
            $parts[] = FormChromeCss::styleTag();
            $customCss = FormChromeCss::sanitizeCustomCss((string) ($settings['custom_css'] ?? ''));
            if ($customCss !== '') {
                $parts[] = FormChromeCss::customStyleTag($customCss);
            }
        }

        $beforeForm = $this->hooks->run(RendererHooks::BEFORE_FORM, $formContext);
        if ($beforeForm !== '') {
            $parts[] = $beforeForm;
        }

        $formNameAttr = e((string) $form->name);
        if ($nestable) {
            $parts[] = '<div class="' . FormTailwind::FORM . '" role="form" data-vforms-form-id="' . $formId . '" data-vforms-form-name="' . $formNameAttr . '" data-vforms-form-action="' . $action . '" data-vforms-form-nav="' . $navAttr . '" data-vforms-steps-style="' . $stepsStyleAttr . '" data-vforms-form-channel="' . $channelAttr . '" data-vforms-nestable="1">';
        } else {
            $parts[] = '<form class="' . FormTailwind::FORM . '" method="post" action="' . $action . '" data-vforms-form-id="' . $formId . '" data-vforms-form-name="' . $formNameAttr . '" data-vforms-form-nav="' . $navAttr . '" data-vforms-steps-style="' . $stepsStyleAttr . '" data-vforms-form-channel="' . $channelAttr . '" enctype="multipart/form-data" novalidate>';
        }

        $intro = trim((string) ($settings['intro_text'] ?? ''));
        if ($intro !== '') {
            $parts[] = '<div class="' . FormTailwind::INTRO . '" data-vforms-form-intro>' . nl2br(e($intro)) . '</div>';
        }

        if (in_array($navigation, [FormComposableArchitecture::NAV_STEPS, FormComposableArchitecture::NAV_TABS], true) && $steps !== []) {
            $parts[] = $this->renderNavigatedFields($form, $schema, $fields, $steps, $navigation, $forEditor, $stepsStyle, $nestable, $prefillValues);
        } else {
            $parts[] = '<div class="' . FormTailwind::GRID . '" data-vforms-form-grid>';
            foreach ($fields as $field) {
                if (! is_array($field) || empty($field['name'])) {
                    continue;
                }
                $parts[] = $this->renderField($form, $schema, $field, $forEditor, $nestable, $prefillValues);
            }
            $parts[] = '</div>';
        }

        if ($settings['honeypot'] ?? true) {
            $hp = e((string) ($settings['honeypot_field'] ?? '_gotcha'));
            $parts[] = '<input type="text" name="' . $hp . '" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="' . FormTailwind::HONEYPOT . '" data-vforms-honeypot />';
        }

        $captchaConfig = $this->captcha->publicConfig($settings);
        if ($captchaConfig !== null && ! $forEditor) {
            $parts[] = '<div class="' . FormTailwind::FIELD_FULL . '" data-vforms-captcha data-vforms-captcha-driver="' . e($captchaConfig['driver']) . '" data-vforms-captcha-sitekey="' . e($captchaConfig['site_key']) . '"></div>';
        }

        $parts[] = '<div class="' . FormTailwind::MESSAGE . '" data-vforms-form-message hidden></div>';
        $parts[] = $this->renderResultPanel();

        $beforeActions = $this->hooks->run(RendererHooks::BEFORE_ACTIONS, $formContext);
        if ($beforeActions !== '') {
            $parts[] = $beforeActions;
        }

        $parts[] = '<div class="' . FormTailwind::ACTIONS . '" data-vforms-form-actions>';
        foreach ($actions as $formAction) {
            if (! is_array($formAction) || empty($formAction['id'])) {
                continue;
            }
            $parts[] = '<button type="button" class="' . FormTailwind::BTN_GHOST . '" data-vforms-form-action="' . e((string) $formAction['id']) . '">'
                . e((string) ($formAction['label'] ?? $formAction['id']))
                . '</button>';
        }
        $multiPanel = in_array($navigation, [FormComposableArchitecture::NAV_STEPS, FormComposableArchitecture::NAV_TABS], true)
            && count($steps) > 1;
        if ($navigation === FormComposableArchitecture::NAV_STEPS && count($steps) > 1) {
            $parts[] = '<button type="button" class="' . FormTailwind::BTN_GHOST . '" data-vforms-form-prev hidden>' . $backLabel . '</button>';
            $parts[] = '<button type="button" class="' . FormTailwind::BTN_PRIMARY . '" data-vforms-form-next>' . $continueLabel . '</button>';
        }
        // Nestable preview lives inside Filament's <form>: a real type=submit would
        // submit the admin Edit page instead of the managed form runtime.
        $submitType = $nestable ? 'button' : 'submit';
        $parts[] = '<button type="' . $submitType . '" class="' . FormTailwind::BTN_PRIMARY . '" data-vforms-form-submit' . ($multiPanel ? ' hidden' : '') . '>' . $submitLabel . '</button>';
        $parts[] = '</div>';

        $afterActions = $this->hooks->run(RendererHooks::AFTER_ACTIONS, $formContext);
        if ($afterActions !== '') {
            $parts[] = $afterActions;
        }

        $outro = trim((string) ($settings['outro_text'] ?? ''));
        if ($outro !== '') {
            $parts[] = '<div class="' . FormTailwind::OUTRO . '" data-vforms-form-outro>' . nl2br(e($outro)) . '</div>';
        }

        $parts[] = $nestable ? '</div>' : '</form>';

        $afterForm = $this->hooks->run(RendererHooks::AFTER_FORM, $formContext);
        if ($afterForm !== '') {
            $parts[] = $afterForm;
        }

        return implode("\n", $parts);
    }

    private function renderResultPanel(): string
    {
        $againLabel = e(FormsLang::get('runtime.submit_another', 'Submit Another Response'));
        $checkSvg = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        $refreshSvg = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 4v6h6M20 20v-6h-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M20 9A8 8 0 0 0 6.3 6.3L4 10M4 15a8 8 0 0 0 13.7 2.7L20 14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

        return '<div class="' . FormTailwind::RESULT . '" data-vforms-form-result hidden>'
            . '<div class="' . FormTailwind::RESULT_HEADER . '">'
            . '<div class="' . FormTailwind::RESULT_ICON . '" aria-hidden="true">' . $checkSvg . '</div>'
            . '<div class="' . FormTailwind::RESULT_TITLE . '" data-vforms-form-result-title></div>'
            . '</div>'
            . '<div class="' . FormTailwind::RESULT_BODY . '">'
            . '<p class="' . FormTailwind::RESULT_MESSAGE . '" data-vforms-form-result-message></p>'
            . '<p class="' . FormTailwind::RESULT_META . '" data-vforms-form-result-meta></p>'
            . '<p class="' . FormTailwind::RESULT_LOCKED . '" data-vforms-form-result-locked hidden></p>'
            . '<div class="' . FormTailwind::RESULT_ACTIONS . '">'
            . '<button type="button" class="' . FormTailwind::RESULT_AGAIN . '" data-vforms-form-result-again hidden>'
            . $refreshSvg . '<span data-vforms-form-result-again-label>' . $againLabel . '</span>'
            . '</button>'
            . '</div>'
            . '</div>'
            . '</div>';
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @param  list<array<string, mixed>>  $steps
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $prefillValues
     */
    private function renderNavigatedFields(
        Form $form,
        array $schema,
        array $fields,
        array $steps,
        string $navigation,
        bool $forEditor,
        string $stepsStyle = FormComposableArchitecture::STEPS_STYLE_PROGRESS,
        bool $nestable = false,
        array $prefillValues = [],
    ): string {
        $isTabs = $navigation === FormComposableArchitecture::NAV_TABS;
        $html = [];

        if ($isTabs) {
            $html[] = '<div class="' . FormTailwind::TABS . '" role="tablist" data-vforms-form-tabs>';
            foreach ($steps as $i => $step) {
                if (! is_array($step) || empty($step['id'])) {
                    continue;
                }
                $tabClass = $i === 0 ? FormTailwind::TAB_ACTIVE : FormTailwind::TAB;
                $html[] = '<button type="button" class="' . $tabClass . '" role="tab" data-vforms-form-tab="' . e((string) $step['id']) . '" data-vforms-tab-active="' . ($i === 0 ? '1' : '0') . '">'
                    . e((string) ($step['label'] ?? $step['id']))
                    . '</button>';
            }
            $html[] = '</div>';
        } else {
            $styleClass = match ($stepsStyle) {
                FormComposableArchitecture::STEPS_STYLE_CIRCLES => ' vforms-form-steps--circles',
                FormComposableArchitecture::STEPS_STYLE_SIMPLE => ' vforms-form-steps--simple',
                default => ' vforms-form-steps--progress',
            };
            $html[] = '<ol class="' . FormTailwind::STEPS . $styleClass . '" data-vforms-form-steps data-vforms-steps-style="' . e($stepsStyle) . '" style="visibility:hidden">';
            foreach ($steps as $i => $step) {
                if (! is_array($step) || empty($step['id'])) {
                    continue;
                }
                $state = $i === 0 ? 'active' : 'upcoming';
                $stepClass = $i === 0 ? FormTailwind::STEP_ACTIVE : FormTailwind::STEP;
                $indexClass = $i === 0 ? FormTailwind::STEP_INDEX_ACTIVE : FormTailwind::STEP_INDEX;
                $label = e(FormStepLabels::forStepper((string) ($step['label'] ?? $step['id'])));
                $html[] = '<li class="' . $stepClass . '" data-vforms-form-step-label="' . e((string) $step['id']) . '" data-vforms-step-active="' . ($i === 0 ? '1' : '0') . '" data-vforms-step-state="' . $state . '">'
                    . '<span class="' . $indexClass . '" data-vforms-step-index>' . ($i + 1) . '</span>'
                    . '<span class="vforms-form-step__label">' . $label . '</span>'
                    . '</li>';
            }
            $html[] = '</ol>';
        }

        foreach ($steps as $i => $step) {
            if (! is_array($step) || empty($step['id'])) {
                continue;
            }
            $stepId = (string) $step['id'];
            $hidden = $i === 0 ? '' : ' hidden';
            $html[] = '<div class="' . FormTailwind::PANEL . ' ' . FormTailwind::GRID . '" data-vforms-form-panel="' . e($stepId) . '"' . $hidden . '>';
            $desc = trim((string) ($step['description'] ?? ''));
            if ($desc !== '') {
                $html[] = '<div class="' . FormTailwind::PANEL_DESC . ' ' . FormTailwind::FIELD_FULL . '">' . e($desc) . '</div>';
            }
            foreach ($fields as $field) {
                if (! is_array($field) || empty($field['name'])) {
                    continue;
                }
                if ((string) ($field['step'] ?? '') !== $stepId) {
                    continue;
                }
                $html[] = $this->renderField($form, $schema, $field, $forEditor, $nestable, $prefillValues);
            }
            $html[] = '</div>';
        }

        $orphans = array_values(array_filter(
            $fields,
            static fn ($f): bool => is_array($f) && filled($f['name'] ?? null) && blank($f['step'] ?? null),
        ));
        if ($orphans !== []) {
            $html[] = '<div class="' . FormTailwind::PANEL . ' ' . FormTailwind::GRID . '" data-vforms-form-panel="__default__">';
            foreach ($orphans as $field) {
                /** @var array<string, mixed> $field */
                $html[] = $this->renderField($form, $schema, $field, $forEditor, $nestable, $prefillValues);
            }
            $html[] = '</div>';
        }

        return implode("\n", $html);
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $prefillValues
     */
    private function renderField(
        Form $form,
        array $schema,
        array $field,
        bool $forEditor,
        bool $nestable = false,
        array $prefillValues = [],
    ): string {
        $name = (string) $field['name'];
        $safeName = e($name);
        $id = 'vforms-form-' . $safeName;
        $label = e((string) ($field['label'] ?? $name));
        $type = (string) ($field['type'] ?? 'text');
        $required = (bool) ($field['required'] ?? false);
        $placeholder = e((string) ($field['placeholder'] ?? ''));
        $help = trim((string) ($field['help'] ?? ''));
        $width = (string) ($field['width'] ?? 'full');
        $requiredMark = $required ? ' <span class="' . FormTailwind::REQ . '">*</span>' : '';
        // Nestable preview sits inside Filament's <form>: HTML required would block admin Save.
        $requiredAttr = ($required && ! $nestable) ? ' required' : '';
        $isInfoUi = ($field['ui'] ?? null) === 'info';
        $wrapClass = $type === 'hidden'
            ? FormTailwind::FIELD_HIDDEN
            : FormTailwind::fieldWrap($width);
        if ($isInfoUi && $type !== 'hidden') {
            $wrapClass .= ' ' . FormTailwind::FIELD_INFO;
        }
        $controlClass = $isInfoUi ? FormTailwind::CONTROL_INFO : FormTailwind::CONTROL;
        $fieldAttrs = is_array($field['attrs'] ?? null) ? $field['attrs'] : [];
        $attrsHtml = $this->htmlAttrs($fieldAttrs, skip: ['rows', 'class']);

        $fieldContext = $this->hooks->fieldContext($form, $field, $schema, [
            'for_editor' => $forEditor,
            'nestable' => $nestable,
            'prefill' => $prefillValues,
        ]);
        $beforeField = $this->hooks->run(RendererHooks::BEFORE_FIELD, $fieldContext);

        $prefillRaw = $prefillValues[$name] ?? $field['default'] ?? null;
        $prefillValue = is_scalar($prefillRaw) || $prefillRaw === null
            ? (string) ($prefillRaw ?? '')
            : '';
        $valueAttr = $prefillValue !== '' ? ' value="' . e($prefillValue) . '"' : '';

        if ($type === 'heading') {
            $html = '<div class="' . $wrapClass . '" data-vforms-field="' . $safeName . '" data-vforms-field-type="heading">'
                . '<h3 class="' . FormTailwind::HEADING . '">' . $label . '</h3>'
                . ($help !== '' ? '<p class="' . FormTailwind::HELP . '">' . e($help) . '</p>' : '')
                . '</div>';

            return $beforeField . $html . $this->hooks->run(RendererHooks::AFTER_FIELD, $fieldContext);
        }

        if ($type === 'html') {
            $content = FormHtmlContent::fromField($field);
            if ($content === '' && $forEditor) {
                $content = '<p class="' . FormTailwind::EDITOR_HINT . '">' . e(FormsLang::get(
                    'fields.html_content_empty',
                    'Add HTML content in Design → HTML content.',
                )) . '</p>';
            }

            $html = '<div class="' . $wrapClass . '" data-vforms-field="' . $safeName . '" data-vforms-field-type="html">'
                . '<div class="' . FormTailwind::HTML_BLOCK . '">' . $content . '</div></div>';

            return $beforeField . $html . $this->hooks->run(RendererHooks::AFTER_FIELD, $fieldContext);
        }

        if ($type === 'comparison_list') {
            $empty = e((string) ($field['empty_text'] ?? ''));
            $colItem = e((string) ($field['column_item'] ?? 'Item'));
            $colMeta = e((string) ($field['column_meta'] ?? 'Meta'));
            $colResult = e((string) ($field['column_result'] ?? 'Result'));
            $extraColumns = ComparisonExtraColumnResolver::normalizeList(
                is_array($field['extra_columns'] ?? null) ? $field['extra_columns'] : [],
            );
            $extraTh = '';
            foreach ($extraColumns as $col) {
                $extraTh .= '<th class="' . FormTailwind::COMPARISON_TH . '">' . e((string) $col['label']) . '</th>';
            }
            $config = htmlspecialchars(
                json_encode([
                    'source_field' => (string) ($field['source_field'] ?? ''),
                    'compare_left' => (string) ($field['compare_left'] ?? ''),
                    'compare_meta' => (string) ($field['compare_meta'] ?? ''),
                    'operator' => (string) ($field['operator'] ?? 'gte'),
                    'display' => (string) ($field['display'] ?? 'table'),
                    'column_item' => (string) ($field['column_item'] ?? 'Item'),
                    'column_meta' => (string) ($field['column_meta'] ?? 'Meta'),
                    'column_result' => (string) ($field['column_result'] ?? 'Result'),
                    'extra_columns' => $extraColumns,
                    'result_pass' => (string) ($field['result_pass'] ?? 'OK'),
                    'result_fail' => (string) ($field['result_fail'] ?? 'Fail'),
                    'result_bypass' => (string) ($field['result_bypass'] ?? 'Override'),
                    'row_pass' => (string) ($field['row_pass'] ?? ''),
                    'row_fail' => (string) ($field['row_fail'] ?? ''),
                    'row_bypass' => (string) ($field['row_bypass'] ?? ''),
                    'bypass_fields' => is_array($field['bypass_fields'] ?? null) ? array_values($field['bypass_fields']) : [],
                    'bypass_field' => (string) ($field['bypass_field'] ?? ''),
                    'empty_text' => (string) ($field['empty_text'] ?? ''),
                ], JSON_UNESCAPED_UNICODE) ?: '{}',
                ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5,
                'UTF-8',
            );
            $config = str_replace("'", '&#39;', $config);

            $html = '<div class="' . $wrapClass . '" data-vforms-field="' . $safeName . '" data-vforms-field-type="comparison_list" data-vforms-field-step="' . e((string) ($field['step'] ?? '')) . '">'
                . '<label class="' . FormTailwind::LABEL . '">' . $label . '</label>'
                . '<div class="' . FormTailwind::COMPARISON_LIST . '" data-vforms-comparison-list="' . $safeName . '" data-vforms-comparison-config=\'' . $config . '\'>'
                . '<p class="' . FormTailwind::COMPARISON_EMPTY . '">' . $empty . '</p>'
                . '<table class="' . FormTailwind::COMPARISON_TABLE . ' hidden" aria-hidden="true">'
                . '<thead class="' . FormTailwind::COMPARISON_THEAD . '"><tr>'
                . '<th class="' . FormTailwind::COMPARISON_TH . '">' . $colItem . '</th>'
                . '<th class="' . FormTailwind::COMPARISON_TH . '">' . $colMeta . '</th>'
                . $extraTh
                . '<th class="' . FormTailwind::COMPARISON_TH . '">' . $colResult . '</th>'
                . '</tr></thead><tbody></tbody></table>'
                . '</div>'
                . ($help !== '' ? '<p class="' . FormTailwind::HELP . '">' . e($help) . '</p>' : '')
                . '</div>';

            return $beforeField . $html . $this->hooks->run(RendererHooks::AFTER_FIELD, $fieldContext);
        }

        if ($type === 'repeater') {
            $html = $this->renderRepeater($safeName, $field, $label, $help, $wrapClass, $requiredMark);

            return $beforeField . $html . $this->hooks->run(RendererHooks::AFTER_FIELD, $fieldContext);
        }

        if ($type === 'calculated') {
            $html = $this->renderCalculated($safeName, $field, $label, $help, $wrapClass, $requiredMark);

            return $beforeField . $html . $this->hooks->run(RendererHooks::AFTER_FIELD, $fieldContext);
        }

        $control = match ($type) {
            'textarea' => '<textarea id="' . $id . '" name="' . $safeName . '" rows="' . e((string) (($fieldAttrs['rows'] ?? null) ?: ($isInfoUi ? '1' : '4'))) . '" class="' . $controlClass . '" placeholder="' . $placeholder . '"' . $requiredAttr . $attrsHtml . '>' . e($prefillValue) . '</textarea>',
            'select' => $this->renderSelect($id, $safeName, $field, $requiredAttr, $prefillValue),
            'tags' => $this->renderTags($id, $safeName, $field, $requiredAttr),
            'search' => $this->renderTypeahead($id, $safeName, $field, $placeholder, $requiredAttr, $prefillValue),
            'radio' => $this->renderRadio($safeName, $field, $requiredAttr, $prefillValue),
            'checkbox' => $this->renderCheckbox($id, $safeName, $label, $help, $requiredAttr, $requiredMark, $prefillValue === '1' || $prefillValue === 'true' || $prefillRaw === true || $prefillRaw === 1),
            'verify' => $this->renderVerify($id, $safeName, $field, $placeholder, $requiredAttr, $prefillValue),
            'file' => '<input id="' . $id . '" type="file" name="' . $safeName . '" class="' . $controlClass . '"' . $requiredAttr . $attrsHtml . ' />',
            'signature' => '<div class="' . FormTailwind::SIGNATURE . '" data-vforms-signature="' . $safeName . '"><canvas class="' . FormTailwind::SIGNATURE_CANVAS . '" width="400" height="140"></canvas>'
                . '<input type="hidden" name="' . $safeName . '" value="" />'
                . '<button type="button" class="' . FormTailwind::BTN_GHOST . '" data-vforms-signature-clear>Clear</button></div>',
            'hidden' => '<input id="' . $id . '" type="hidden" name="' . $safeName . '" value="' . e($prefillValue !== '' ? $prefillValue : (string) ($field['default'] ?? '')) . '" />',
            default => '<input id="' . $id . '" type="' . e($this->inputType($type)) . '" name="' . $safeName . '" class="' . $controlClass . '" placeholder="' . $placeholder . '"' . $requiredAttr . $attrsHtml . $valueAttr . ' />',
        };

        $labelHtml = in_array($type, ['checkbox', 'hidden'], true)
            ? ''
            : '<label for="' . $id . '" class="' . FormTailwind::LABEL . '">' . $label . $requiredMark . '</label>';

        // Checkbox help is rendered inside the control (Tailwind UI description pattern).
        $helpHtml = ($help !== '' && $type !== 'checkbox')
            ? '<p class="' . FormTailwind::HELP . '">' . e($help) . '</p>'
            : '';

        $tagsVerifyLabel = $type === 'tags' ? trim((string) ($field['verify_label'] ?? '')) : '';
        $hasVerifyStatus = $type === 'verify' || $tagsVerifyLabel !== '';

        $statusHtml = $hasVerifyStatus
            ? '<p class="' . FormTailwind::VERIFY_STATUS . '" data-vforms-verify-status="' . $safeName . '" hidden></p>'
            : '';

        $errorHtml = in_array($type, ['heading', 'html', 'hidden', 'verify'], true) || $tagsVerifyLabel !== ''
            ? ''
            : '<p class="' . FormTailwind::FIELD_ERROR . '" data-vforms-field-error="' . $safeName . '" hidden></p>';

        $editorHint = '';
        if ($forEditor && filled($field['data_source'] ?? null)) {
            $editorHint = '<p class="' . FormTailwind::EDITOR_HINT . '">Data source: ' . e((string) $field['data_source']) . ' (' . e((string) ($field['data_source_mode'] ?? 'options')) . ')</p>';
        }

        $visibility = is_array($field['visibility'] ?? null) ? $field['visibility'] : [];
        $visMode = e((string) ($visibility['mode'] ?? 'always'));
        // Hide until runtime evaluates rules (avoids flash for when/unless).
        if (in_array($visibility['mode'] ?? 'always', ['when', 'unless'], true)) {
            $wrapClass .= ' ' . FormTailwind::FIELD_HIDDEN;
        }
        $visJson = htmlspecialchars(
            json_encode($visibility, JSON_UNESCAPED_UNICODE) ?: '{}',
            ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5,
            'UTF-8',
        );
        $visJson = str_replace("'", '&#39;', $visJson);

        $fillMap = FillMap::toAssoc($field['fill_map'] ?? null);
        $fillMapAttr = '';
        if ($fillMap !== []) {
            $fillMapJson = htmlspecialchars(
                json_encode($fillMap, JSON_UNESCAPED_UNICODE) ?: '{}',
                ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5,
                'UTF-8',
            );
            $fillMapJson = str_replace("'", '&#39;', $fillMapJson);
            $fillMapAttr = ' data-vforms-fill-map=\'' . $fillMapJson . '\'';
        }

        $displayTemplate = trim((string) ($field['display_template'] ?? ''));
        $displayTemplateAttr = '';
        if ($displayTemplate !== '') {
            // Double-encode: plain attr for debug + base64 so {{#if}} survives any HTML/Blade pass.
            $displayTemplateAttr = ' data-vforms-display-template="' . e($displayTemplate) . '"'
                . ' data-vforms-display-template-b64="' . e(base64_encode($displayTemplate)) . '"';
        }

        return $beforeField
            . '<div class="' . $wrapClass . '" data-vforms-field="' . $safeName . '" data-vforms-field-type="' . e($type) . '" data-vforms-field-step="' . e((string) ($field['step'] ?? '')) . '" data-vforms-data-source="' . e((string) ($field['data_source'] ?? '')) . '" data-vforms-data-source-mode="' . e((string) ($field['data_source_mode'] ?? '')) . '"' . ($isInfoUi ? ' data-vforms-ui="info"' : '') . ' data-vforms-visibility-mode="' . $visMode . '" data-vforms-visibility=\'' . $visJson . '\'' . $fillMapAttr . $displayTemplateAttr . '>'
            . $labelHtml
            . $control
            . $statusHtml
            . $errorHtml
            . $helpHtml
            . $editorHint
            . '</div>'
            . $this->hooks->run(RendererHooks::AFTER_FIELD, $fieldContext);
    }

    /**
     * Tailwind UI “list with description”: checkbox left, label + hint right.
     *
     * @see https://tailwindcss.com/plus/ui-blocks/application-ui/forms/checkboxes
     */
    private function renderCheckbox(
        string $id,
        string $name,
        string $label,
        string $help,
        string $requiredAttr,
        string $requiredMark,
        bool $checked = false,
    ): string {
        $describedBy = $help !== '' ? ' aria-describedby="' . $id . '-description"' : '';
        $checkedAttr = $checked ? ' checked' : '';

        $html = '<div class="' . FormTailwind::CHECK_ROW . '">'
            . '<div class="' . FormTailwind::CHECK_CONTROL . '">'
            . '<input id="' . $id . '" type="checkbox" name="' . $name . '" value="1" class="' . FormTailwind::CHECKBOX_INPUT . '"' . $requiredAttr . $describedBy . $checkedAttr . ' />'
            . '</div>'
            . '<div class="' . FormTailwind::CHECK_COPY . '">'
            . '<label for="' . $id . '" class="' . FormTailwind::CHECK_LABEL . '">' . $label . $requiredMark . '</label>';

        if ($help !== '') {
            $html .= '<p id="' . $id . '-description" class="' . FormTailwind::CHECK_DESCRIPTION . '">' . e($help) . '</p>';
        }

        $html .= '</div></div>';

        return $html;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderVerify(string $id, string $name, array $field, string $placeholder, string $requiredAttr, string $prefillValue = ''): string
    {
        $btn = e((string) ($field['verify_label'] ?? 'Check'));
        $runChecks = ($field['verify_run_checks'] ?? true) ? '1' : '0';
        $valueAttr = $prefillValue !== '' ? ' value="' . e($prefillValue) . '"' : '';

        return '<div class="' . FormTailwind::VERIFY_ROW . '">'
            . '<input id="' . $id . '" type="text" name="' . $name . '" class="' . FormTailwind::CONTROL . ' min-w-0 flex-1" placeholder="' . $placeholder . '"' . $requiredAttr . $valueAttr . ' autocomplete="off" />'
            . '<button type="button" class="' . FormTailwind::BTN_GHOST . ' shrink-0 whitespace-nowrap" data-vforms-verify-field="' . $name . '" data-vforms-verify-run-checks="' . $runChecks . '">' . $btn . '</button>'
            . '</div>';
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderRadio(string $name, array $field, string $requiredAttr, string $prefillValue = ''): string
    {
        $options = is_array($field['options'] ?? null) ? $field['options'] : [];
        $html = '<div class="' . FormTailwind::RADIOS . '" role="radiogroup">';
        foreach ($options as $i => $option) {
            if (! is_array($option)) {
                continue;
            }
            $value = e((string) ($option['value'] ?? ''));
            $label = e((string) ($option['label'] ?? $option['value'] ?? ''));
            $oid = 'vforms-form-' . $name . '-' . $i;
            $checked = $prefillValue !== '' && $prefillValue === (string) ($option['value'] ?? '') ? ' checked' : '';
            $html .= '<label class="' . FormTailwind::CHECK_ROW . '" for="' . $oid . '">'
                . '<div class="' . FormTailwind::CHECK_CONTROL . '">'
                . '<input id="' . $oid . '" type="radio" name="' . $name . '" value="' . $value . '" class="' . FormTailwind::RADIO_INPUT . '"' . $requiredAttr . $checked . ' />'
                . '</div>'
                . '<div class="' . FormTailwind::CHECK_COPY . '">'
                . '<span class="' . FormTailwind::CHECK_LABEL . '">' . $label . '</span>'
                . '</div></label>';
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderTypeahead(string $id, string $name, array $field, string $placeholder, string $requiredAttr, string $prefillValue = ''): string
    {
        $listId = $id . '-list';
        $valueAttr = $prefillValue !== '' ? ' value="' . e($prefillValue) . '"' : '';

        return '<div class="' . FormTailwind::TYPEAHEAD . '" data-vforms-typeahead="' . $name . '">'
            . '<input id="' . $id . '" type="search" class="' . FormTailwind::CONTROL . '" placeholder="' . $placeholder . '"' . $requiredAttr
            . ' autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="' . $listId . '" data-vforms-typeahead-query />'
            . '<input type="hidden" name="' . $name . '"' . $valueAttr . ' data-vforms-typeahead-value />'
            . '<ul id="' . $listId . '" class="' . FormTailwind::TYPEAHEAD_LIST . '" role="listbox" hidden></ul>'
            . '</div>';
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderTags(string $id, string $name, array $field, string $requiredAttr): string
    {
        $placeholder = e((string) ($field['placeholder'] ?? 'Search and add…'));
        $html = '<div class="' . FormTailwind::TAGS . '" data-vforms-tags="' . $name . '">';
        $html .= '<div class="' . FormTailwind::TAGS_CHIPS . '" data-vforms-tags-chips></div>';
        $html .= '<div class="' . FormTailwind::TYPEAHEAD . '" data-vforms-tags-combobox>';
        $html .= '<input id="' . $id . '" type="text" class="' . FormTailwind::CONTROL . '" placeholder="' . $placeholder . '" autocomplete="off" inputmode="search" data-vforms-tags-picker role="combobox" aria-autocomplete="list" aria-expanded="false"' . $requiredAttr . ' />';
        $html .= '<ul class="' . FormTailwind::TYPEAHEAD_LIST . '" role="listbox" data-vforms-tags-list hidden></ul>';
        $html .= '</div>';
        $html .= '<div class="' . FormTailwind::TAGS_VALUES . '" data-vforms-tags-values></div>';
        $html .= '</div>';

        $verifyLabel = trim((string) ($field['verify_label'] ?? ''));
        if ($verifyLabel === '') {
            return $html;
        }

        $runChecks = ($field['verify_run_checks'] ?? true) ? '1' : '0';

        return '<div class="' . FormTailwind::VERIFY_ROW . '">'
            . '<div class="min-w-0 flex-1">' . $html . '</div>'
            . '<button type="button" class="' . FormTailwind::BTN_GHOST . ' shrink-0 whitespace-nowrap self-end" data-vforms-verify-field="' . $name . '" data-vforms-verify-run-checks="' . $runChecks . '">'
            . e($verifyLabel)
            . '</button>'
            . '</div>';
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderSelect(string $id, string $name, array $field, string $requiredAttr, string $prefillValue = ''): string
    {
        $options = is_array($field['options'] ?? null) ? $field['options'] : [];
        $html = '<select id="' . $id . '" name="' . $name . '" class="' . FormTailwind::CONTROL . '"' . $requiredAttr . '>';
        $html .= '<option value="">' . e((string) ($field['placeholder'] ?? '—')) . '</option>';

        foreach ($options as $option) {
            if (! is_array($option)) {
                continue;
            }
            $value = e((string) ($option['value'] ?? ''));
            $label = e((string) ($option['label'] ?? $option['value'] ?? ''));
            $selected = $prefillValue !== '' && $prefillValue === (string) ($option['value'] ?? '') ? ' selected' : '';
            $html .= '<option value="' . $value . '"' . $selected . '>' . $label . '</option>';
        }

        $html .= '</select>';

        return $html;
    }

    private function inputType(string $type): string
    {
        return match ($type) {
            'email', 'number', 'tel', 'url', 'hidden', 'date', 'file' => $type,
            'datetime' => 'datetime-local',
            default => 'text',
        };
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @param  list<string>  $skip
     */
    private function htmlAttrs(array $attrs, array $skip = []): string
    {
        $html = '';

        foreach ($attrs as $key => $value) {
            $name = strtolower(trim((string) $key));
            if ($name === '' || in_array($name, $skip, true) || ! preg_match('/^[a-z][a-z0-9_-]*$/', $name)) {
                continue;
            }
            if ($value === false || $value === null) {
                continue;
            }
            if ($value === true || $value === '') {
                $html .= ' ' . e($name);

                continue;
            }
            $html .= ' ' . e($name) . '="' . e((string) $value) . '"';
        }

        return $html;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderRepeater(
        string $safeName,
        array $field,
        string $label,
        string $help,
        string $wrapClass,
        string $requiredMark,
    ): string {
        $subfields = RepeaterFieldSupport::subfields($field);
        $config = htmlspecialchars(
            json_encode([
                'subfields' => $subfields,
                'min_rows' => RepeaterFieldSupport::minRows($field),
                'max_rows' => RepeaterFieldSupport::maxRows($field),
                'add_label' => (string) ($field['add_label'] ?? 'Add row'),
                'item_label' => (string) ($field['item_label'] ?? 'Row'),
            ], JSON_UNESCAPED_UNICODE) ?: '{}',
            ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5,
            'UTF-8',
        );
        $config = str_replace("'", '&#39;', $config);

        $html = '<div class="' . $wrapClass . '" data-vforms-field="' . $safeName . '" data-vforms-field-type="repeater" data-vforms-field-step="' . e((string) ($field['step'] ?? '')) . '">'
            . '<label class="' . FormTailwind::LABEL . '">' . $label . $requiredMark . '</label>'
            . '<div class="' . FormTailwind::REPEATER . '" data-vforms-repeater="' . $safeName . '" data-vforms-repeater-config=\'' . $config . '\'>'
            . '<div class="' . FormTailwind::REPEATER_ROWS . '" data-vforms-repeater-rows></div>'
            . '<button type="button" class="' . FormTailwind::BTN_GHOST . ' ' . FormTailwind::REPEATER_ADD . '" data-vforms-repeater-add>'
            . e((string) ($field['add_label'] ?? 'Add row'))
            . '</button>'
            . '</div>'
            . ($help !== '' ? '<p class="' . FormTailwind::HELP . '">' . e($help) . '</p>' : '')
            . '</div>';

        return $html;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderCalculated(
        string $safeName,
        array $field,
        string $label,
        string $help,
        string $wrapClass,
        string $requiredMark,
    ): string {
        $formula = e((string) ($field['formula'] ?? ''));

        return '<div class="' . $wrapClass . '" data-vforms-field="' . $safeName . '" data-vforms-field-type="calculated" data-vforms-field-step="' . e((string) ($field['step'] ?? '')) . '">'
            . '<label class="' . FormTailwind::LABEL . '">' . $label . $requiredMark . '</label>'
            . '<div class="' . FormTailwind::CALCULATED . '" data-vforms-calculated="' . $safeName . '" data-vforms-calculated-formula="' . $formula . '">'
            . '<span data-vforms-calculated-display>—</span>'
            . '<input type="hidden" name="' . $safeName . '" value="" data-vforms-calculated-value />'
            . '</div>'
            . ($help !== '' ? '<p class="' . FormTailwind::HELP . '">' . e($help) . '</p>' : '')
            . '</div>';
    }
}
