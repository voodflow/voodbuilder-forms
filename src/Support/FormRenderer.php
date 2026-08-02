<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

use Voodflow\VoodbuilderForms\Models\BuilderForm;

/**
 * Renders a managed form as HTML from its schema.
 *
 * Uses scoped CSS (not Tailwind utilities) so fields stay visible on public
 * pages even when the site CSS has not scanned form class names.
 *
 * Works without VoodBuilder / Voodflow.
 */
final class FormRenderer
{
    /**
     * @param  array<string, mixed>|null  $schema
     * @param  'public'|'admin'  $channel
     */
    public function render(BuilderForm $form, ?array $schema = null, bool $forEditor = false, string $channel = 'public'): string
    {
        $schema ??= $form->normalizedSchema();
        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : FormSchemaDefaults::settings();
        $fields = is_array($schema['fields'] ?? null) ? array_values($schema['fields']) : [];
        $steps = is_array($schema['steps'] ?? null) ? array_values($schema['steps']) : [];
        $actions = is_array($schema['actions'] ?? null) ? array_values($schema['actions']) : [];
        $navigation = (string) ($settings['navigation'] ?? FormComposableArchitecture::NAV_NONE);

        $prefixKey = $channel === 'admin' ? 'runtime.admin_route_prefix' : 'runtime.route_prefix';
        $prefixDefault = $channel === 'admin' ? 'forms-admin' : 'forms';
        $prefix = trim((string) config('voodbuilder-forms.'.$prefixKey, $prefixDefault), '/');
        $action = e(url($prefix.'/'.$form->getKey().'/submit'));
        $formId = e((string) $form->getKey());
        $submitLabel = e((string) ($settings['submit_label'] ?? 'Submit'));
        $navAttr = e($navigation);
        $channelAttr = e($channel);

        $parts = [];
        $parts[] = $this->scopedCss();
        $parts[] = '<form class="vb-form vb-gjs-form" method="post" action="'.$action.'" data-voodbuilder-form-id="'.$formId.'" data-vb-form-nav="'.$navAttr.'" data-vb-form-channel="'.$channelAttr.'" enctype="multipart/form-data" novalidate>';

        $intro = trim((string) ($settings['intro_text'] ?? ''));
        if ($intro !== '') {
            $parts[] = '<div class="vb-form-intro">'.nl2br(e($intro)).'</div>';
        }

        if (in_array($navigation, [FormComposableArchitecture::NAV_STEPS, FormComposableArchitecture::NAV_TABS], true) && $steps !== []) {
            $parts[] = $this->renderNavigatedFields($fields, $steps, $navigation, $forEditor);
        } else {
            $parts[] = '<div class="vb-form-grid">';
            foreach ($fields as $field) {
                if (! is_array($field) || empty($field['name'])) {
                    continue;
                }
                $parts[] = $this->renderField($field, $forEditor);
            }
            $parts[] = '</div>';
        }

        if ($settings['honeypot'] ?? true) {
            $hp = e((string) ($settings['honeypot_field'] ?? '_gotcha'));
            $parts[] = '<input type="text" name="'.$hp.'" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="vb-form-honeypot" />';
        }

        $parts[] = '<div class="vb-form-message" data-vb-form-message hidden></div>';
        $parts[] = '<div class="vb-form-actions">';
        foreach ($actions as $formAction) {
            if (! is_array($formAction) || empty($formAction['id'])) {
                continue;
            }
            $parts[] = '<button type="button" class="vb-form-btn vb-form-btn--ghost" data-vb-form-action="'.e((string) $formAction['id']).'">'
                .e((string) ($formAction['label'] ?? $formAction['id']))
                .'</button>';
        }
        if ($navigation === FormComposableArchitecture::NAV_STEPS && count($steps) > 1) {
            $parts[] = '<button type="button" class="vb-form-btn vb-form-btn--ghost" data-vb-form-prev hidden>Back</button>';
            $parts[] = '<button type="button" class="vb-form-btn vb-form-btn--primary" data-vb-form-next>Continue</button>';
        }
        $parts[] = '<button type="submit" class="vb-form-btn vb-form-btn--primary vb-form-submit"'.($navigation === FormComposableArchitecture::NAV_STEPS && count($steps) > 1 ? ' hidden' : '').'>'.$submitLabel.'</button>';
        $parts[] = '</div>';

        $outro = trim((string) ($settings['outro_text'] ?? ''));
        if ($outro !== '') {
            $parts[] = '<div class="vb-form-outro">'.nl2br(e($outro)).'</div>';
        }

        $parts[] = '</form>';

        return implode("\n", $parts);
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @param  list<array<string, mixed>>  $steps
     */
    private function renderNavigatedFields(array $fields, array $steps, string $navigation, bool $forEditor): string
    {
        $isTabs = $navigation === FormComposableArchitecture::NAV_TABS;
        $html = [];

        if ($isTabs) {
            $html[] = '<div class="vb-form-tabs" role="tablist">';
            foreach ($steps as $i => $step) {
                if (! is_array($step) || empty($step['id'])) {
                    continue;
                }
                $active = $i === 0 ? ' is-active' : '';
                $html[] = '<button type="button" class="vb-form-tab'.$active.'" role="tab" data-vb-form-tab="'.e((string) $step['id']).'">'
                    .e((string) ($step['label'] ?? $step['id']))
                    .'</button>';
            }
            $html[] = '</div>';
        } else {
            $html[] = '<ol class="vb-form-steps">';
            foreach ($steps as $i => $step) {
                if (! is_array($step) || empty($step['id'])) {
                    continue;
                }
                $active = $i === 0 ? ' is-active' : '';
                $html[] = '<li class="vb-form-step'.$active.'" data-vb-form-step-label="'.e((string) $step['id']).'">'
                    .'<span class="vb-form-step__index">'.($i + 1).'</span> '
                    .e((string) ($step['label'] ?? $step['id']))
                    .'</li>';
            }
            $html[] = '</ol>';
        }

        foreach ($steps as $i => $step) {
            if (! is_array($step) || empty($step['id'])) {
                continue;
            }
            $stepId = (string) $step['id'];
            $hidden = $i === 0 ? '' : ' hidden';
            $html[] = '<div class="vb-form-panel vb-form-grid" data-vb-form-panel="'.e($stepId).'"'.$hidden.'>';
            $desc = trim((string) ($step['description'] ?? ''));
            if ($desc !== '') {
                $html[] = '<div class="vb-form-panel__desc">'.e($desc).'</div>';
            }
            foreach ($fields as $field) {
                if (! is_array($field) || empty($field['name'])) {
                    continue;
                }
                if ((string) ($field['step'] ?? '') !== $stepId) {
                    continue;
                }
                $html[] = $this->renderField($field, $forEditor);
            }
            $html[] = '</div>';
        }

        $orphans = array_values(array_filter(
            $fields,
            static fn ($f): bool => is_array($f) && filled($f['name'] ?? null) && blank($f['step'] ?? null),
        ));
        if ($orphans !== []) {
            $html[] = '<div class="vb-form-panel vb-form-grid" data-vb-form-panel="__default__">';
            foreach ($orphans as $field) {
                /** @var array<string, mixed> $field */
                $html[] = $this->renderField($field, $forEditor);
            }
            $html[] = '</div>';
        }

        return implode("\n", $html);
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderField(array $field, bool $forEditor): string
    {
        $name = (string) $field['name'];
        $safeName = e($name);
        $id = 'vb-form-'.$safeName;
        $label = e((string) ($field['label'] ?? $name));
        $type = (string) ($field['type'] ?? 'text');
        $required = (bool) ($field['required'] ?? false);
        $placeholder = e((string) ($field['placeholder'] ?? ''));
        $help = trim((string) ($field['help'] ?? ''));
        $width = (string) ($field['width'] ?? 'full');
        $requiredMark = $required ? ' <span class="vb-form-req">*</span>' : '';
        $requiredAttr = $required ? ' required' : '';

        if ($type === 'heading') {
            return '<div class="vb-form-field vb-form-field--'.$width.'" data-vb-field="'.$safeName.'" data-vb-field-type="heading">'
                .'<h3 class="vb-form-heading">'.$label.'</h3>'
                .($help !== '' ? '<p class="vb-form-help">'.e($help).'</p>' : '')
                .'</div>';
        }

        if ($type === 'html') {
            // Only allow a tiny safe subset: escaped text with newlines → paragraphs.
            $content = nl2br(e((string) ($field['default'] ?? $field['help'] ?? '')));

            return '<div class="vb-form-field vb-form-field--'.$width.'" data-vb-field="'.$safeName.'" data-vb-field-type="html">'
                .'<div class="vb-form-html">'.$content.'</div></div>';
        }

        $control = match ($type) {
            'textarea' => '<textarea id="'.$id.'" name="'.$safeName.'" rows="4" class="vb-form-control" placeholder="'.$placeholder.'"'.$requiredAttr.'></textarea>',
            'select' => $this->renderSelect($id, $safeName, $field, $requiredAttr),
            'radio' => $this->renderRadio($safeName, $field, $requiredAttr),
            'checkbox' => '<label class="vb-form-check"><input id="'.$id.'" type="checkbox" name="'.$safeName.'" value="1" class="vb-form-control"'.$requiredAttr.' /> <span>'.$label.'</span></label>',
            'verify' => $this->renderVerify($id, $safeName, $field, $placeholder, $requiredAttr),
            'file' => '<input id="'.$id.'" type="file" name="'.$safeName.'" class="vb-form-control"'.$requiredAttr.' />',
            'signature' => '<div class="vb-form-signature" data-vb-signature="'.$safeName.'"><canvas class="vb-form-signature__canvas" width="400" height="140"></canvas>'
                .'<input type="hidden" name="'.$safeName.'" value="" />'
                .'<button type="button" class="vb-form-btn vb-form-btn--ghost" data-vb-signature-clear>Clear</button></div>',
            'hidden' => '<input id="'.$id.'" type="hidden" name="'.$safeName.'" value="'.e((string) ($field['default'] ?? '')).'" />',
            default => '<input id="'.$id.'" type="'.e($this->inputType($type)).'" name="'.$safeName.'" class="vb-form-control" placeholder="'.$placeholder.'"'.$requiredAttr.' />',
        };

        $labelHtml = in_array($type, ['checkbox', 'hidden'], true)
            ? ''
            : '<label for="'.$id.'" class="vb-form-label">'.$label.$requiredMark.'</label>';

        $helpHtml = $help !== ''
            ? '<p class="vb-form-help">'.e($help).'</p>'
            : '';

        $statusHtml = $type === 'verify'
            ? '<p class="vb-form-verify-status" data-vb-verify-status="'.$safeName.'" hidden></p>'
            : '';

        $editorHint = '';
        if ($forEditor && filled($field['data_source'] ?? null)) {
            $editorHint = '<p class="vb-form-editor-hint">Data source: '.e((string) $field['data_source']).' ('.e((string) ($field['data_source_mode'] ?? 'options')).')</p>';
        }

        $visibility = is_array($field['visibility'] ?? null) ? $field['visibility'] : [];
        $visMode = e((string) ($visibility['mode'] ?? 'always'));
        $visJson = e(json_encode($visibility, JSON_UNESCAPED_UNICODE) ?: '{}');

        return '<div class="vb-form-field vb-form-field--'.$width.'" data-vb-field="'.$safeName.'" data-vb-field-type="'.e($type).'" data-vb-field-step="'.e((string) ($field['step'] ?? '')).'" data-vb-data-source="'.e((string) ($field['data_source'] ?? '')).'" data-vb-data-source-mode="'.e((string) ($field['data_source_mode'] ?? '')).'" data-vb-visibility-mode="'.$visMode.'" data-vb-visibility="'.$visJson.'">'
            .$labelHtml
            .$control
            .$statusHtml
            .$helpHtml
            .$editorHint
            .'</div>';
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderVerify(string $id, string $name, array $field, string $placeholder, string $requiredAttr): string
    {
        $btn = e((string) ($field['verify_label'] ?? 'Check'));
        $runChecks = ($field['verify_run_checks'] ?? true) ? '1' : '0';

        return '<div class="vb-form-verify">'
            .'<input id="'.$id.'" type="text" name="'.$name.'" class="vb-form-control" placeholder="'.$placeholder.'"'.$requiredAttr.' autocomplete="off" />'
            .'<button type="button" class="vb-form-btn vb-form-btn--ghost" data-vb-verify-field="'.$name.'" data-vb-verify-run-checks="'.$runChecks.'">'.$btn.'</button>'
            .'</div>';
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderRadio(string $name, array $field, string $requiredAttr): string
    {
        $options = is_array($field['options'] ?? null) ? $field['options'] : [];
        $html = '<div class="vb-form-radios" role="radiogroup">';
        foreach ($options as $i => $option) {
            if (! is_array($option)) {
                continue;
            }
            $value = e((string) ($option['value'] ?? ''));
            $label = e((string) ($option['label'] ?? $option['value'] ?? ''));
            $oid = 'vb-form-'.$name.'-'.$i;
            $html .= '<label class="vb-form-check" for="'.$oid.'">'
                .'<input id="'.$oid.'" type="radio" name="'.$name.'" value="'.$value.'" class="vb-form-control"'.$requiredAttr.' />'
                .'<span>'.$label.'</span></label>';
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderSelect(string $id, string $name, array $field, string $requiredAttr): string
    {
        $options = is_array($field['options'] ?? null) ? $field['options'] : [];
        $html = '<select id="'.$id.'" name="'.$name.'" class="vb-form-control"'.$requiredAttr.'>';
        $html .= '<option value="">'.e((string) ($field['placeholder'] ?? '—')).'</option>';

        foreach ($options as $option) {
            if (! is_array($option)) {
                continue;
            }
            $value = e((string) ($option['value'] ?? ''));
            $label = e((string) ($option['label'] ?? $option['value'] ?? ''));
            $html .= '<option value="'.$value.'">'.$label.'</option>';
        }

        $html .= '</select>';

        return $html;
    }

    private function inputType(string $type): string
    {
        return match ($type) {
            'email', 'number', 'tel', 'url', 'search', 'hidden', 'date', 'file' => $type,
            'datetime' => 'datetime-local',
            default => 'text',
        };
    }

    private function scopedCss(): string
    {
        return <<<'CSS'
<style data-vb-forms-css>
.vb-form{display:block;width:100%;box-sizing:border-box;color:#0f172a;font-size:14px;line-height:1.45}
.vb-form *,.vb-form *::before,.vb-form *::after{box-sizing:border-box}
.vb-form-grid{display:flex;flex-wrap:wrap;gap:1rem;margin:0}
.vb-form-field{width:100%;min-width:0}
.vb-form-field--half{width:calc(50% - .5rem)}
.vb-form-field--third{width:calc(33.333% - .67rem)}
.vb-form-field--two_thirds{width:calc(66.666% - .34rem)}
.vb-form-field.is-hidden{display:none!important}
@media (max-width:720px){
  .vb-form-field--half,.vb-form-field--third,.vb-form-field--two_thirds{width:100%}
}
.vb-form-label{display:block;margin:0 0 .35rem;font-weight:600}
.vb-form-req{color:#ef4444}
.vb-form-control{display:block;width:100%;border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;padding:.55rem .75rem;font:inherit;color:inherit}
.vb-form-control:focus{outline:2px solid #38bdf8;outline-offset:1px}
.vb-form-help,.vb-form-editor-hint,.vb-form-panel__desc,.vb-form-verify-status{margin:.35rem 0 0;font-size:12px;color:#64748b}
.vb-form-verify-status[data-state="ok"]{color:#15803d}
.vb-form-verify-status[data-state="error"]{color:#b91c1c}
.vb-form-intro,.vb-form-outro{margin:0 0 1rem;color:#475569}
.vb-form-heading{margin:0;font-size:1.1rem;font-weight:700}
.vb-form-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem;align-items:center}
.vb-form-btn{appearance:none;border:0;border-radius:.5rem;padding:.6rem 1.1rem;font:inherit;font-weight:600;cursor:pointer}
.vb-form-btn--primary{background:#0284c7;color:#fff}
.vb-form-btn--ghost{background:#e2e8f0;color:#0f172a}
.vb-form-message{margin-top:.75rem;font-size:13px}
.vb-form-message[data-state="ok"]{color:#15803d}
.vb-form-message[data-state="error"],.vb-form-message[data-state="blocked"]{color:#b91c1c}
.vb-form-honeypot{position:absolute!important;left:-9999px!important}
.vb-form-tabs{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 1rem}
.vb-form-tab{appearance:none;border:1px solid #cbd5e1;background:#fff;border-radius:999px;padding:.4rem .9rem;cursor:pointer;font:inherit}
.vb-form-tab.is-active{background:#0284c7;border-color:#0284c7;color:#fff}
.vb-form-steps{display:flex;flex-wrap:wrap;gap:.75rem;list-style:none;margin:0 0 1rem;padding:0}
.vb-form-step{display:flex;align-items:center;gap:.4rem;color:#64748b;font-size:13px}
.vb-form-step.is-active{color:#0284c7;font-weight:600}
.vb-form-step__index{display:inline-flex;width:1.4rem;height:1.4rem;align-items:center;justify-content:center;border-radius:999px;background:#e2e8f0;font-size:12px}
.vb-form-step.is-active .vb-form-step__index{background:#0284c7;color:#fff}
.vb-form-check{display:inline-flex;align-items:center;gap:.5rem}
.vb-form-radios{display:flex;flex-direction:column;gap:.4rem}
.vb-form-verify{display:flex;gap:.5rem;align-items:stretch}
.vb-form-verify .vb-form-control{flex:1}
.vb-form-verify .vb-form-btn{white-space:nowrap}
.vb-form-signature{display:flex;flex-direction:column;gap:.5rem}
.vb-form-signature__canvas{border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;touch-action:none;max-width:100%}
.vb-managed-form{min-height:3rem}
</style>
CSS;
    }
}
