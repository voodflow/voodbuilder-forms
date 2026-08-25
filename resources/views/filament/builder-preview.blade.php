<div
    class="vforms-builder-preview sticky top-4 space-y-3"
    data-vforms-builder-preview-root="1"
    data-vforms-preview-steps-style="{{ $stepsStyle }}"
>
    <style data-vforms-builder-preview-css>
        /* Site theme tokens (VoodBuilder) — preview matches public page colors */
        .vforms-builder-preview {
@foreach ($themeLightVars as $name => $value)
            {{ $name }}: {{ $value }};
@endforeach
            --vforms-preview-brand: var(--color-vp-brand-2);
            --vforms-preview-brand-strong: var(--color-vp-brand-1);
            --vforms-preview-bg: var(--color-vp-bg-elv, var(--color-vp-bg));
            --vforms-preview-bg-muted: var(--color-vp-bg-alt);
            --vforms-preview-text: var(--color-vp-text-1);
            --vforms-preview-text-muted: var(--color-vp-text-2);
            --vforms-preview-text-soft: var(--color-vp-text-3);
            --vforms-preview-divider: var(--color-vp-divider);
            --vforms-preview-control-bg: var(--color-vp-bg-elv, #ffffff);
            --vforms-preview-readonly-bg: var(--color-vp-bg-elv, #ffffff);
            --vforms-preview-readonly-text: var(--color-vp-text-1);
            --vforms-preview-ghost-bg: var(--color-vp-bg-alt);
            --vforms-preview-info-bg: color-mix(in srgb, var(--vforms-preview-brand-strong) 12%, var(--vforms-preview-bg));
            --vforms-preview-info-border: color-mix(in srgb, var(--vforms-preview-brand-strong) 32%, var(--vforms-preview-divider));
            --vforms-preview-info-text: var(--vforms-preview-brand-strong);
        }
        .dark .vforms-builder-preview {
@foreach ($themeDarkVars as $name => $value)
            {{ $name }}: {{ $value }};
@endforeach
            --vforms-preview-brand: var(--color-vp-brand-2);
            --vforms-preview-brand-strong: var(--color-vp-brand-1);
            --vforms-preview-bg: var(--color-vp-bg-elv, var(--color-vp-bg));
            --vforms-preview-bg-muted: var(--color-vp-bg-alt);
            --vforms-preview-text: var(--color-vp-text-1);
            --vforms-preview-text-muted: var(--color-vp-text-2);
            --vforms-preview-text-soft: var(--color-vp-text-3);
            --vforms-preview-divider: var(--color-vp-divider);
            --vforms-preview-control-bg: var(--color-vp-bg-elv);
            --vforms-preview-readonly-bg: var(--color-vp-bg-elv);
            --vforms-preview-readonly-text: var(--color-vp-text-1);
            --vforms-preview-ghost-bg: var(--color-vp-bg-alt);
            --vforms-preview-info-bg: color-mix(in srgb, var(--vforms-preview-brand) 18%, var(--vforms-preview-control-bg));
            --vforms-preview-info-border: color-mix(in srgb, var(--vforms-preview-brand) 40%, var(--vforms-preview-divider));
            --vforms-preview-info-text: var(--vforms-preview-brand);
        }
        .vforms-builder-preview .vforms-form {
            /* Remap chrome tokens so FormChromeCss follows site theme */
            --vforms-brand: var(--vforms-preview-brand);
            --vforms-brand-strong: var(--vforms-preview-brand-strong);
            --vforms-bg: var(--vforms-preview-control-bg);
            --vforms-bg-muted: var(--vforms-preview-bg-muted);
            --vforms-text: var(--vforms-preview-text);
            --vforms-text-muted: var(--vforms-preview-text-muted);
            --vforms-text-soft: var(--vforms-preview-text-soft);
            --vforms-divider: var(--vforms-preview-divider);
            color: var(--vforms-preview-text);
            font-size: 0.95rem;
            line-height: 1.5;
        }
        .vforms-builder-preview .vforms-form-control {
            border: 1px solid var(--vforms-preview-divider) !important;
            background-color: var(--vforms-preview-control-bg) !important;
            color: var(--vforms-preview-text) !important;
            box-shadow: inset 0 1px 2px rgb(15 23 42 / 4%);
        }
        .dark .vforms-builder-preview .vforms-form-control {
            box-shadow: inset 0 1px 2px rgb(0 0 0 / 25%);
        }
        .vforms-builder-preview .vforms-form-control[readonly],
        .vforms-builder-preview .vforms-form-control:disabled,
        .vforms-builder-preview .vforms-calculated {
            border-color: var(--vforms-preview-divider) !important;
            background-color: var(--vforms-preview-readonly-bg) !important;
            color: var(--vforms-preview-readonly-text) !important;
        }
        .vforms-builder-preview .vforms-calculated {
            display: flex;
            align-items: center;
            box-shadow: inset 0 1px 2px rgb(15 23 42 / 4%);
        }
        .dark .vforms-builder-preview .vforms-calculated {
            box-shadow: inset 0 1px 2px rgb(0 0 0 / 25%);
        }
        .vforms-builder-preview .vforms-repeater__row {
            border: 1px solid var(--vforms-preview-divider) !important;
            background-color: var(--vforms-preview-control-bg) !important;
            border-radius: 0.5rem !important;
        }
        .vforms-builder-preview .vforms-repeater__row-title {
            color: var(--vforms-preview-text) !important;
        }
        .vforms-builder-preview .vforms-form-control--info {
            border-color: var(--vforms-preview-info-border) !important;
            background-color: var(--vforms-preview-info-bg) !important;
            color: var(--vforms-preview-info-text) !important;
            overflow: hidden !important;
            height: auto !important;
            min-height: 2.75em;
            field-sizing: content;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        .vforms-builder-preview .vforms-form-verify {
            flex-wrap: nowrap !important;
        }
        .vforms-builder-preview .vforms-form-verify .vforms-form-btn {
            white-space: nowrap !important;
            flex-shrink: 0 !important;
        }
        .vforms-builder-preview .vforms-form-btn--primary {
            background-color: var(--vforms-preview-brand) !important;
            border-color: var(--vforms-preview-brand) !important;
            color: #fff !important;
        }
        .vforms-builder-preview .vforms-form-btn--ghost {
            background-color: var(--vforms-preview-ghost-bg) !important;
            border: 1px solid var(--vforms-preview-divider) !important;
            color: var(--vforms-preview-text) !important;
        }
        .vforms-builder-preview .vforms-form-label,
        .vforms-builder-preview .vforms-form-heading {
            color: var(--vforms-preview-text) !important;
        }
        .vforms-builder-preview .vforms-form-help,
        .vforms-builder-preview .vforms-form-panel__desc,
        .vforms-builder-preview .vforms-form-intro,
        .vforms-builder-preview .vforms-form-outro {
            color: var(--vforms-preview-text-muted) !important;
        }
        /* Step colors come from FormChromeCss variants — do not flatten progress/circles/simple */
        .vforms-builder-preview .vforms-comparison-empty {
            display: block;
        }
        .dark .vforms-builder-preview .vforms-comparison-row--pass {
            background: color-mix(in srgb, #22c55e 16%, transparent);
        }
        .dark .vforms-builder-preview .vforms-comparison-row--fail {
            background: color-mix(in srgb, #ef4444 16%, transparent);
        }
        .dark .vforms-builder-preview .vforms-comparison-row--bypass {
            background: color-mix(in srgb, #f59e0b 16%, transparent);
        }
        .dark .vforms-builder-preview .vforms-comparison-result--pass,
        .dark .vforms-builder-preview .vforms-form-verify-status[data-state="ok"],
        .dark .vforms-builder-preview .vforms-form-field-error[data-state="ok"] {
            color: #86efac;
        }
        .dark .vforms-builder-preview .vforms-comparison-result--fail,
        .dark .vforms-builder-preview .vforms-form-verify-status[data-state="error"],
        .dark .vforms-builder-preview .vforms-form-field-error,
        .dark .vforms-builder-preview .vforms-form-field-error[data-state="error"] {
            color: #fca5a5;
        }
        .dark .vforms-builder-preview .vforms-comparison-result--bypass {
            color: #fcd34d;
        }
        .dark .vforms-builder-preview .vforms-comparison-empty {
            border-color: color-mix(in srgb, #60a5fa 45%, var(--vforms-preview-divider));
            background: color-mix(in srgb, #3b82f6 18%, transparent);
            color: #bfdbfe;
        }
        .dark .vforms-builder-preview .vforms-form-message[data-state="ok"] {
            color: #86efac;
            background: color-mix(in srgb, #22c55e 16%, transparent);
            border-color: color-mix(in srgb, #22c55e 40%, var(--vforms-preview-divider));
        }
        .dark .vforms-builder-preview .vforms-form-message[data-state="error"] {
            color: #fca5a5;
            background: color-mix(in srgb, #ef4444 16%, transparent);
            border-color: color-mix(in srgb, #ef4444 40%, var(--vforms-preview-divider));
        }
        .dark .vforms-builder-preview .vforms-form-message[data-state="blocked"] {
            color: #fcd34d;
            background: color-mix(in srgb, #f59e0b 16%, transparent);
            border-color: color-mix(in srgb, #f59e0b 40%, var(--vforms-preview-divider));
        }
        .dark .vforms-builder-preview .vforms-form-message[data-state="info"] {
            color: #bfdbfe;
            background: color-mix(in srgb, #3b82f6 16%, transparent);
            border-color: color-mix(in srgb, #3b82f6 40%, var(--vforms-preview-divider));
        }
        /* Frame colors via CSS vars — Tailwind dark: may not be in Filament's scanned CSS */
        .vforms-builder-preview__frame {
            background-color: var(--vforms-preview-bg) !important;
            border: 1px solid var(--vforms-preview-divider) !important;
            color: var(--vforms-preview-text);
            box-shadow: 0 1px 2px rgb(15 23 42 / 6%);
            padding: 1.5rem 1.75rem !important;
        }
        .dark .vforms-builder-preview__frame {
            box-shadow: 0 1px 2px rgb(0 0 0 / 35%);
        }
        @media (min-width: 768px) {
            .vforms-builder-preview__frame {
                padding: 1.75rem 2rem !important;
            }
        }
        .vforms-builder-preview__frame .vforms-form {
            max-width: 100%;
        }
        /* Keep tags/typeahead menus outside the frame clip (labs select, etc.). */
        .vforms-builder-preview,
        .vforms-builder-preview__frame {
            overflow: visible !important;
        }
        .vforms-builder-preview .vforms-typeahead {
            z-index: 40;
        }
        .vforms-builder-preview .vforms-typeahead__list {
            z-index: 50;
            /* Open upward: last-step fields sit at the bottom of the sticky preview. */
            top: auto !important;
            bottom: calc(100% + 0.25rem);
            max-height: 12rem;
        }
    </style>

    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
            {{ \Voodflow\Vforms\Support\FormsLang::get('builder.preview', 'Preview') }}
        </h3>
        @if ($saveHint)
            <span class="text-xs text-amber-600 dark:text-amber-400">
                {{ \Voodflow\Vforms\Support\FormsLang::get('builder.preview_save_hint', 'Save once to enable interactive lookup / submit') }}
            </span>
        @else
            <span class="text-xs text-emerald-600 dark:text-emerald-400">
                {{ \Voodflow\Vforms\Support\FormsLang::get('builder.preview_live_hint', 'Interactive — try verify, tags and submit') }}
            </span>
        @endif
    </div>

    <div
        @class([
            'vforms-builder-preview__frame rounded-2xl p-6 md:p-8',
            'pointer-events-none opacity-90' => $saveHint,
        ])
        {{-- wire:key must sit on wire:ignore so Livewire remounts when schema/style changes --}}
        wire:ignore
        wire:key="vforms-builder-preview-frame-{{ $formId }}-{{ $previewKey }}"
    >
        @if ($interactive)
            <div
                class="vb-admin-form-mount w-full"
                data-vforms-managed-form="{{ $formId }}"
                data-vforms-form-action="{{ $schemaUrl }}/submit"
                data-vforms-form-mount="{{ $formId }}"
                data-vforms-forms-channel="admin"
                data-vforms-source="admin"
                data-vforms-builder-preview="1"
            >
                <script type="application/json" data-vforms-preview-payload>
                    {!! json_encode($previewPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
                </script>
                {!! $html !!}
            </div>
        @else
            <div class="w-full" data-vforms-builder-preview="1">
                {!! $html !!}
            </div>
        @endif
    </div>
</div>
