<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Models\Form;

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
    public function render(Form $form, ?array $schema = null, bool $forEditor = false, string $channel = 'public'): string
    {
        $schema ??= $form->normalizedSchema();
        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : FormSchemaDefaults::settings();
        $fields = is_array($schema['fields'] ?? null) ? array_values($schema['fields']) : [];
        $steps = is_array($schema['steps'] ?? null) ? array_values($schema['steps']) : [];
        $actions = is_array($schema['actions'] ?? null) ? array_values($schema['actions']) : [];
        $navigation = (string) ($settings['navigation'] ?? FormComposableArchitecture::NAV_NONE);

        $prefixKey = $channel === 'admin' ? 'runtime.admin_route_prefix' : 'runtime.route_prefix';
        $prefixDefault = $channel === 'admin' ? 'forms-admin' : 'forms';
        $prefix = trim((string) config('vforms.'.$prefixKey, $prefixDefault), '/');
        $action = e(url($prefix.'/'.$form->getKey().'/submit'));
        $formId = e((string) $form->getKey());
        $submitLabel = e((string) ($settings['submit_label'] ?? 'Submit'));
        $navAttr = e($navigation);
        $channelAttr = e($channel);

        $parts = [];
        $parts[] = $this->scopedCss();
        $parts[] = '<form class="vforms-form vforms-editor-form" method="post" action="'.$action.'" data-vforms-form-id="'.$formId.'" data-vforms-form-nav="'.$navAttr.'" data-vforms-form-channel="'.$channelAttr.'" enctype="multipart/form-data" novalidate>';

        $intro = trim((string) ($settings['intro_text'] ?? ''));
        if ($intro !== '') {
            $parts[] = '<div class="vforms-form-intro">'.nl2br(e($intro)).'</div>';
        }

        if (in_array($navigation, [FormComposableArchitecture::NAV_STEPS, FormComposableArchitecture::NAV_TABS], true) && $steps !== []) {
            $parts[] = $this->renderNavigatedFields($fields, $steps, $navigation, $forEditor);
        } else {
            $parts[] = '<div class="vforms-form-grid">';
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
            $parts[] = '<input type="text" name="'.$hp.'" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="vforms-form-honeypot" />';
        }

        $parts[] = '<div class="vforms-form-message" data-vforms-form-message hidden></div>';
        $parts[] = '<div class="vforms-form-actions">';
        foreach ($actions as $formAction) {
            if (! is_array($formAction) || empty($formAction['id'])) {
                continue;
            }
            $parts[] = '<button type="button" class="vforms-form-btn vforms-form-btn--ghost" data-vforms-form-action="'.e((string) $formAction['id']).'">'
                .e((string) ($formAction['label'] ?? $formAction['id']))
                .'</button>';
        }
        if ($navigation === FormComposableArchitecture::NAV_STEPS && count($steps) > 1) {
            $parts[] = '<button type="button" class="vforms-form-btn vforms-form-btn--ghost" data-vforms-form-prev hidden>Back</button>';
            $parts[] = '<button type="button" class="vforms-form-btn vforms-form-btn--primary" data-vforms-form-next>Continue</button>';
        }
        $parts[] = '<button type="submit" class="vforms-form-btn vforms-form-btn--primary vforms-form-submit"'.($navigation === FormComposableArchitecture::NAV_STEPS && count($steps) > 1 ? ' hidden' : '').'>'.$submitLabel.'</button>';
        $parts[] = '</div>';

        $outro = trim((string) ($settings['outro_text'] ?? ''));
        if ($outro !== '') {
            $parts[] = '<div class="vforms-form-outro">'.nl2br(e($outro)).'</div>';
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
            $html[] = '<div class="vforms-form-tabs" role="tablist">';
            foreach ($steps as $i => $step) {
                if (! is_array($step) || empty($step['id'])) {
                    continue;
                }
                $active = $i === 0 ? ' is-active' : '';
                $html[] = '<button type="button" class="vforms-form-tab'.$active.'" role="tab" data-vforms-form-tab="'.e((string) $step['id']).'">'
                    .e((string) ($step['label'] ?? $step['id']))
                    .'</button>';
            }
            $html[] = '</div>';
        } else {
            $html[] = '<ol class="vforms-form-steps">';
            foreach ($steps as $i => $step) {
                if (! is_array($step) || empty($step['id'])) {
                    continue;
                }
                $active = $i === 0 ? ' is-active' : '';
                $html[] = '<li class="vforms-form-step'.$active.'" data-vforms-form-step-label="'.e((string) $step['id']).'">'
                    .'<span class="vforms-form-step__index">'.($i + 1).'</span> '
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
            $html[] = '<div class="vforms-form-panel vforms-form-grid" data-vforms-form-panel="'.e($stepId).'"'.$hidden.'>';
            $desc = trim((string) ($step['description'] ?? ''));
            if ($desc !== '') {
                $html[] = '<div class="vforms-form-panel__desc">'.e($desc).'</div>';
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
            $html[] = '<div class="vforms-form-panel vforms-form-grid" data-vforms-form-panel="__default__">';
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
        $id = 'vforms-form-'.$safeName;
        $label = e((string) ($field['label'] ?? $name));
        $type = (string) ($field['type'] ?? 'text');
        $required = (bool) ($field['required'] ?? false);
        $placeholder = e((string) ($field['placeholder'] ?? ''));
        $help = trim((string) ($field['help'] ?? ''));
        $width = (string) ($field['width'] ?? 'full');
        $requiredMark = $required ? ' <span class="vforms-form-req">*</span>' : '';
        $requiredAttr = $required ? ' required' : '';

        if ($type === 'heading') {
            return '<div class="vforms-form-field vforms-form-field--'.$width.'" data-vforms-field="'.$safeName.'" data-vforms-field-type="heading">'
                .'<h3 class="vforms-form-heading">'.$label.'</h3>'
                .($help !== '' ? '<p class="vforms-form-help">'.e($help).'</p>' : '')
                .'</div>';
        }

        if ($type === 'html') {
            // Only allow a tiny safe subset: escaped text with newlines → paragraphs.
            $content = nl2br(e((string) ($field['default'] ?? $field['help'] ?? '')));

            return '<div class="vforms-form-field vforms-form-field--'.$width.'" data-vforms-field="'.$safeName.'" data-vforms-field-type="html">'
                .'<div class="vforms-form-html">'.$content.'</div></div>';
        }

        $control = match ($type) {
            'textarea' => '<textarea id="'.$id.'" name="'.$safeName.'" rows="4" class="vforms-form-control" placeholder="'.$placeholder.'"'.$requiredAttr.'></textarea>',
            'select' => $this->renderSelect($id, $safeName, $field, $requiredAttr),
            'tags' => $this->renderTags($id, $safeName, $field, $requiredAttr),
            'search' => $this->renderTypeahead($id, $safeName, $field, $placeholder, $requiredAttr),
            'radio' => $this->renderRadio($safeName, $field, $requiredAttr),
            'checkbox' => '<label class="vforms-form-check"><input id="'.$id.'" type="checkbox" name="'.$safeName.'" value="1" class="vforms-form-control"'.$requiredAttr.' /> <span>'.$label.'</span></label>',
            'verify' => $this->renderVerify($id, $safeName, $field, $placeholder, $requiredAttr),
            'file' => '<input id="'.$id.'" type="file" name="'.$safeName.'" class="vforms-form-control"'.$requiredAttr.' />',
            'signature' => '<div class="vforms-form-signature" data-vforms-signature="'.$safeName.'"><canvas class="vforms-form-signature__canvas" width="400" height="140"></canvas>'
                .'<input type="hidden" name="'.$safeName.'" value="" />'
                .'<button type="button" class="vforms-form-btn vforms-form-btn--ghost" data-vforms-signature-clear>Clear</button></div>',
            'hidden' => '<input id="'.$id.'" type="hidden" name="'.$safeName.'" value="'.e((string) ($field['default'] ?? '')).'" />',
            default => '<input id="'.$id.'" type="'.e($this->inputType($type)).'" name="'.$safeName.'" class="vforms-form-control" placeholder="'.$placeholder.'"'.$requiredAttr.' />',
        };

        $labelHtml = in_array($type, ['checkbox', 'hidden'], true)
            ? ''
            : '<label for="'.$id.'" class="vforms-form-label">'.$label.$requiredMark.'</label>';

        $helpHtml = $help !== ''
            ? '<p class="vforms-form-help">'.e($help).'</p>'
            : '';

        $statusHtml = $type === 'verify'
            ? '<p class="vforms-form-verify-status" data-vforms-verify-status="'.$safeName.'" hidden></p>'
            : '';

        $errorHtml = in_array($type, ['heading', 'html', 'hidden', 'verify'], true)
            ? ''
            : '<p class="vforms-form-field-error" data-vforms-field-error="'.$safeName.'" hidden></p>';

        $editorHint = '';
        if ($forEditor && filled($field['data_source'] ?? null)) {
            $editorHint = '<p class="vforms-form-editor-hint">Data source: '.e((string) $field['data_source']).' ('.e((string) ($field['data_source_mode'] ?? 'options')).')</p>';
        }

        $visibility = is_array($field['visibility'] ?? null) ? $field['visibility'] : [];
        $visMode = e((string) ($visibility['mode'] ?? 'always'));
        // Single-quoted JSON attr: survives HTML entity passes that would turn
        // &quot; back into " inside double-quoted attributes and corrupt the DOM.
        $visJson = htmlspecialchars(
            json_encode($visibility, JSON_UNESCAPED_UNICODE) ?: '{}',
            ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5,
            'UTF-8',
        );
        $visJson = str_replace("'", '&#39;', $visJson);

        return '<div class="vforms-form-field vforms-form-field--'.$width.'" data-vforms-field="'.$safeName.'" data-vforms-field-type="'.e($type).'" data-vforms-field-step="'.e((string) ($field['step'] ?? '')).'" data-vforms-data-source="'.e((string) ($field['data_source'] ?? '')).'" data-vforms-data-source-mode="'.e((string) ($field['data_source_mode'] ?? '')).'" data-vforms-visibility-mode="'.$visMode.'" data-vforms-visibility=\''.$visJson.'\'>'
            .$labelHtml
            .$control
            .$statusHtml
            .$errorHtml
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

        return '<div class="vforms-form-verify">'
            .'<input id="'.$id.'" type="text" name="'.$name.'" class="vforms-form-control" placeholder="'.$placeholder.'"'.$requiredAttr.' autocomplete="off" />'
            .'<button type="button" class="vforms-form-btn vforms-form-btn--ghost" data-vforms-verify-field="'.$name.'" data-vforms-verify-run-checks="'.$runChecks.'">'.$btn.'</button>'
            .'</div>';
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderRadio(string $name, array $field, string $requiredAttr): string
    {
        $options = is_array($field['options'] ?? null) ? $field['options'] : [];
        $html = '<div class="vforms-form-radios" role="radiogroup">';
        foreach ($options as $i => $option) {
            if (! is_array($option)) {
                continue;
            }
            $value = e((string) ($option['value'] ?? ''));
            $label = e((string) ($option['label'] ?? $option['value'] ?? ''));
            $oid = 'vforms-form-'.$name.'-'.$i;
            $html .= '<label class="vforms-form-check" for="'.$oid.'">'
                .'<input id="'.$oid.'" type="radio" name="'.$name.'" value="'.$value.'" class="vforms-form-control"'.$requiredAttr.' />'
                .'<span>'.$label.'</span></label>';
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderTypeahead(string $id, string $name, array $field, string $placeholder, string $requiredAttr): string
    {
        $listId = $id.'-list';

        return '<div class="vforms-typeahead" data-vforms-typeahead="'.$name.'">'
            .'<input id="'.$id.'" type="search" class="vforms-form-control" placeholder="'.$placeholder.'"'.$requiredAttr
            .' autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="'.$listId.'" data-vforms-typeahead-query />'
            .'<input type="hidden" name="'.$name.'" value="" data-vforms-typeahead-value />'
            .'<ul id="'.$listId.'" class="vforms-typeahead__list" role="listbox" hidden></ul>'
            .'</div>';
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderTags(string $id, string $name, array $field, string $requiredAttr): string
    {
        $options = is_array($field['options'] ?? null) ? $field['options'] : [];
        $placeholder = e((string) ($field['placeholder'] ?? 'Add…'));
        $html = '<div class="vforms-tags" data-vforms-tags="'.$name.'">';
        $html .= '<div class="vforms-tags__chips" data-vforms-tags-chips></div>';
        $html .= '<select id="'.$id.'" class="vforms-form-control" data-vforms-tags-picker'.$requiredAttr.'>';
        $html .= '<option value="">'.$placeholder.'</option>';

        foreach ($options as $option) {
            if (! is_array($option)) {
                continue;
            }
            $value = e((string) ($option['value'] ?? ''));
            $label = e((string) ($option['label'] ?? $option['value'] ?? ''));
            $html .= '<option value="'.$value.'">'.$label.'</option>';
        }

        $html .= '</select>';
        $html .= '<div class="vforms-tags__values" data-vforms-tags-values></div>';
        $html .= '</div>';

        return $html;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function renderSelect(string $id, string $name, array $field, string $requiredAttr): string
    {
        $options = is_array($field['options'] ?? null) ? $field['options'] : [];
        $html = '<select id="'.$id.'" name="'.$name.'" class="vforms-form-control"'.$requiredAttr.'>';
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
            'email', 'number', 'tel', 'url', 'hidden', 'date', 'file' => $type,
            'datetime' => 'datetime-local',
            default => 'text',
        };
    }

    private function scopedCss(): string
    {
        return <<<'CSS'
<style data-vforms-css>
.vforms-form{display:block;width:100%;box-sizing:border-box;color:#0f172a;font-size:14px;line-height:1.45}
.vforms-form *,.vforms-form *::before,.vforms-form *::after{box-sizing:border-box}
.vforms-form-grid{display:flex;flex-wrap:wrap;gap:1rem;margin:0}
.vforms-form-field{width:100%;min-width:0}
.vforms-form-field--half{width:calc(50% - .5rem)}
.vforms-form-field--third{width:calc(33.333% - .67rem)}
.vforms-form-field--two_thirds{width:calc(66.666% - .34rem)}
.vforms-form-field.is-hidden{display:none!important}
@media (max-width:720px){
  .vforms-form-field--half,.vforms-form-field--third,.vforms-form-field--two_thirds{width:100%}
}
.vforms-form-label{display:block;margin:0 0 .35rem;font-weight:600}
.vforms-form-req{color:#ef4444}
.vforms-form-control{display:block;width:100%;border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;padding:.55rem .75rem;font:inherit;color:inherit}
.vforms-form-control:focus{outline:2px solid #38bdf8;outline-offset:1px}
.vforms-form-help,.vforms-form-editor-hint,.vforms-form-panel__desc,.vforms-form-verify-status,.vforms-form-field-error{margin:.35rem 0 0;font-size:12px;color:#64748b}
.vforms-form-verify-status[data-state="ok"]{color:#15803d}
.vforms-form-verify-status[data-state="error"],.vforms-form-field-error{color:#b91c1c}
.vforms-form-intro,.vforms-form-outro{margin:0 0 1rem;color:#475569}
.vforms-form-heading{margin:0;font-size:1.1rem;font-weight:700}
.vforms-form-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem;align-items:center}
.vforms-form-btn{appearance:none;border:0;border-radius:.5rem;padding:.6rem 1.1rem;font:inherit;font-weight:600;cursor:pointer}
.vforms-form-btn:disabled{opacity:.45;cursor:not-allowed}
.vforms-form-btn--primary{background:#0284c7;color:#fff}
.vforms-form-btn--ghost{background:#e2e8f0;color:#0f172a}
.vforms-form-message{margin-top:.75rem;font-size:13px}
.vforms-form-message[data-state="ok"]{color:#15803d}
.vforms-form-message[data-state="error"],.vforms-form-message[data-state="blocked"]{color:#b91c1c}
.vforms-form-honeypot{position:absolute!important;left:-9999px!important}
.vforms-form-tabs{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 1rem}
.vforms-form-tab{appearance:none;border:1px solid #cbd5e1;background:#fff;border-radius:999px;padding:.4rem .9rem;cursor:pointer;font:inherit}
.vforms-form-tab.is-active{background:#0284c7;border-color:#0284c7;color:#fff}
.vforms-form-steps{display:flex;flex-wrap:wrap;gap:.75rem;list-style:none;margin:0 0 1rem;padding:0}
.vforms-form-step{display:flex;align-items:center;gap:.4rem;color:#64748b;font-size:13px}
.vforms-form-step.is-active{color:#0284c7;font-weight:600}
.vforms-form-step__index{display:inline-flex;width:1.4rem;height:1.4rem;align-items:center;justify-content:center;border-radius:999px;background:#e2e8f0;font-size:12px}
.vforms-form-step.is-active .vforms-form-step__index{background:#0284c7;color:#fff}
.vforms-form-check{display:inline-flex;align-items:center;gap:.5rem}
.vforms-form-radios{display:flex;flex-direction:column;gap:.4rem}
.vforms-form-verify{display:flex;gap:.5rem;align-items:stretch}
.vforms-form-verify .vforms-form-control{flex:1}
.vforms-form-verify .vforms-form-btn{white-space:nowrap}
.vforms-tags{display:flex;flex-direction:column;gap:.5rem;width:100%}
.vforms-tags__chips{display:flex;flex-wrap:wrap;gap:.35rem;min-height:0}
.vforms-tags__chip{display:inline-flex;align-items:center;gap:.35rem;padding:.25rem .55rem;border-radius:.4rem;background:#e0f2fe;color:#0c4a6e;font-size:13px}
.vforms-tags__chip-remove{appearance:none;border:0;background:transparent;color:inherit;cursor:pointer;font:inherit;line-height:1;padding:0}
.vforms-tags__values{display:none}
.vforms-typeahead{position:relative}
.vforms-typeahead__list{position:absolute;z-index:40;left:0;right:0;top:calc(100% + .25rem);margin:0;padding:.25rem;list-style:none;max-height:16rem;overflow:auto;border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;box-shadow:0 10px 25px rgba(15,23,42,.12)}
.vforms-typeahead__option{display:block;width:100%;text-align:left;border:0;background:transparent;border-radius:.35rem;padding:.45rem .6rem;font:inherit;color:inherit;cursor:pointer}
.vforms-typeahead__option:hover,.vforms-typeahead__option.is-active{background:#e0f2fe;color:#0c4a6e}
.vforms-typeahead__empty{padding:.55rem .6rem;color:#64748b;font-size:12px}
.vforms-form-signature{display:flex;flex-direction:column;gap:.5rem}
.vforms-form-signature__canvas{border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;touch-action:none;max-width:100%}
.vforms-managed-form{min-height:3rem}
</style>
CSS;
    }
}
