{{-- Custom rules studio — single-rule focus like Form Logic mockup --}}
@php
    $cfg = [
        'rules' => $rules ?? [],
        'fieldOptions' => $fieldOptions ?? [],
        'operatorOptions' => $operatorOptions ?? [],
        'operatorGroups' => $operatorGroups ?? [],
        'valueOptions' => $valueOptions ?? [],
        'fieldLabels' => $fieldLabels ?? [],
        'schemaFields' => $schemaFields ?? [],
        'stepOptions' => $stepOptions ?? [],
        'workflowOptions' => $workflowOptions ?? [],
        'customActionOptions' => $customActionOptions ?? [],
        'voodflowEnabled' => (bool) ($voodflowEnabled ?? false),
        'i18n' => $i18n ?? [],
        'statePath' => $statePath ?? 'data.schema.rules',
        'livewireId' => $livewireId ?? null,
        'noRight' => ['is_null', 'is_not_null', 'is_empty', 'is_not_empty', 'is_true', 'is_false'],
    ];
@endphp

<div
    wire:ignore
    class="vrs"
    x-data="vformsRulesStudio(@js($cfg))"
    x-cloak
>
    {{-- Top chrome: title | rule picker | actions --}}
    <div class="vrs-chrome mb-4 flex flex-wrap items-center gap-3 px-3 py-2.5">
        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
            <span class="text-sm font-semibold text-gray-950 dark:text-white" x-text="i18n.title"></span>
            <span class="hidden text-gray-300 sm:inline" aria-hidden="true">|</span>
            <select
                class="vrs-input vrs-select max-w-full sm:max-w-md"
                x-model="openId"
                @change="onSelectRule()"
                x-show="rules.length"
            >
                <template x-for="r in rules" :key="'pick-' + r.id">
                    <option :value="r.id" x-text="r.name || r.id"></option>
                </template>
            </select>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="vrs-btn-ghost" x-show="rule" @click="duplicateRule()" x-text="i18n.duplicate_rule"></button>
            <button type="button" class="vrs-btn-ghost text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-400/10" x-show="rule" @click="requestDeleteRule()" x-text="i18n.delete_rule"></button>
            <button type="button" class="vrs-btn-primary" @click="addRule()">
                <span aria-hidden="true">+</span>
                <span x-text="i18n.add_rule"></span>
            </button>
        </div>
    </div>

    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400" x-show="!rules.length" x-text="i18n.no_rules"></p>

    {{-- Delete confirmation --}}
    <div
        x-show="deleteConfirmOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/50 p-4"
        @keydown.escape.window="cancelDeleteRule()"
    >
        <div
            role="dialog"
            aria-modal="true"
            class="vrs-dialog w-full max-w-md p-5"
            @click.outside="cancelDeleteRule()"
        >
            <h3 class="text-base font-semibold text-gray-950 dark:text-white" x-text="i18n.delete_rule_heading"></h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300" x-text="i18n.delete_rule_confirm"></p>
            <div class="mt-5 flex flex-wrap justify-end gap-2">
                <button type="button" class="vrs-btn-ghost" @click="cancelDeleteRule()" x-text="i18n.delete_rule_cancel"></button>
                <button type="button" class="vrs-btn-danger" @click="confirmDeleteRule()" x-text="i18n.delete_rule"></button>
            </div>
        </div>
    </div>

    <template x-if="rule">
        <div class="vrs-shell overflow-hidden">
            {{-- Identity --}}
            <div class="vrs-shell-header flex flex-wrap items-start justify-between gap-3 px-5 py-4">
                <div class="min-w-0 flex-1">
                    <div class="flex min-w-0 items-center gap-2" x-show="!editingName">
                        <h2 class="truncate text-xl font-semibold text-gray-950 dark:text-white" x-text="rule.name || rule.id"></h2>
                        <button
                            type="button"
                            class="inline-flex shrink-0 items-center justify-center rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/10 dark:hover:text-gray-200"
                            :title="i18n.rename"
                            @click="startRename()"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                            </svg>
                            <span class="sr-only" x-text="i18n.rename"></span>
                        </button>
                    </div>
                    <div class="flex min-w-0 items-center gap-2" x-show="editingName" x-cloak>
                        <input
                            type="text"
                            class="vrs-input w-full text-xl font-semibold"
                            x-ref="nameInput"
                            x-model="rule.name"
                            :placeholder="i18n.name_placeholder"
                            @keydown.enter.prevent="finishRename()"
                            @keydown.escape.prevent="finishRename()"
                            @blur="finishRename()"
                        >
                    </div>
                    <div class="mt-1 font-mono text-xs text-gray-400" x-text="'#' + rule.id"></div>
                </div>
                <label class="flex shrink-0 items-center gap-2 text-sm font-medium text-gray-600 dark:text-gray-300">
                    <span x-text="i18n.active"></span>
                    <button
                        type="button"
                        role="switch"
                        class="relative h-6 w-11 rounded-full transition"
                        :class="rule.enabled ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-white/20'"
                        @click="rule.enabled = !rule.enabled"
                    >
                        <span
                            class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition"
                            :class="rule.enabled && 'translate-x-5'"
                        ></span>
                    </button>
                </label>
            </div>

            <div class="grid gap-0 lg:grid-cols-12">
                {{-- Editor --}}
                <div class="vrs-editor space-y-10 p-5 lg:col-span-7">
                    {{-- IF --}}
                    <section class="vrs-block space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="vrs-badge vrs-badge-if">IF</span>
                                <span class="text-sm text-gray-600 dark:text-gray-300" x-text="i18n.if_when"></span>
                            </div>
                            <div class="vrs-logic-toggle inline-flex p-0.5">
                                <button
                                    type="button"
                                    class="vrs-logic-btn rounded-md px-2.5 py-1 text-xs font-semibold"
                                    :class="rule.conditions.operator === 'and' ? 'is-active' : ''"
                                    @click="rule.conditions.operator = 'and'"
                                    x-text="i18n.logic_all"
                                ></button>
                                <button
                                    type="button"
                                    class="vrs-logic-btn rounded-md px-2.5 py-1 text-xs font-semibold"
                                    :class="rule.conditions.operator === 'or' ? 'is-active' : ''"
                                    @click="rule.conditions.operator = 'or'"
                                    x-text="i18n.logic_any"
                                ></button>
                            </div>
                        </div>

                        <div class="vrs-conditions space-y-2.5">
                            <template x-for="(cond, cIndex) in rule.conditions.rules" :key="rule.id + '-c-' + cIndex">
                                <div class="vrs-condition flex items-stretch gap-2 p-3.5">
                                    <div class="flex w-9 shrink-0 items-center justify-center">
                                        <span class="text-sm font-bold tabular-nums text-gray-500 dark:text-gray-400" x-text="'#' + (cIndex + 1)"></span>
                                    </div>
                                    <div class="grid min-w-0 flex-1 grid-cols-12 items-end gap-2.5">
                                        <div class="col-span-12 sm:col-span-5">
                                            <label class="vrs-label" x-text="i18n.field"></label>
                                            <select class="vrs-input vrs-select" x-model="cond.field">
                                                <template x-for="opt in fieldOptions" :key="opt.value">
                                                    <option :value="opt.value" x-text="opt.label"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div class="col-span-12 sm:col-span-3">
                                            <label class="vrs-label" x-text="i18n.operator"></label>
                                            <select class="vrs-input vrs-select" x-model="cond.operator">
                                                <template x-for="group in operatorGroups" :key="group.label">
                                                    <optgroup :label="group.label">
                                                        <template x-for="opt in group.options" :key="opt.value">
                                                            <option :value="opt.value" x-text="opt.label"></option>
                                                        </template>
                                                    </optgroup>
                                                </template>
                                            </select>
                                        </div>
                                        <div class="col-span-12 sm:col-span-4">
                                            <template x-if="needsRight(cond.operator)">
                                                <div>
                                                    <label class="vrs-label" x-text="valueLabel(cond.operator)"></label>
                                                    <input class="vrs-input" x-model="cond.value">
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <div class="flex w-8 shrink-0 items-center justify-center">
                                        <button type="button" class="text-lg leading-none text-gray-400 hover:text-danger-600" @click="rule.conditions.rules.splice(cIndex, 1)" aria-label="Remove">&times;</button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <button type="button" class="vrs-link" @click="addCondition(rule)" x-text="i18n.add_condition"></button>
                    </section>

                    {{-- THEN --}}
                    <section class="vrs-block space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="vrs-badge vrs-badge-then">THEN</span>
                            <span class="text-sm text-gray-600 dark:text-gray-300" x-text="i18n.then_when"></span>
                        </div>

                        <div class="vrs-action vrs-action--then p-4">
                            <div class="mb-3 flex flex-wrap items-center gap-2">
                                <span class="vrs-action-icon">!</span>
                                <select class="vrs-input vrs-select max-w-xs font-semibold" x-model="rule.actions[0].type" @change="onActionTypeChange(rule.actions[0])">
                                    <template x-for="opt in actionTypeOptions()" :key="'then-' + opt.value">
                                        <option :value="opt.value" x-text="opt.label"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="mb-3" x-show="rule.actions[0].type === 'trigger_workflow'">
                                <label class="vrs-label" x-text="i18n.workflow"></label>
                                <select class="vrs-input vrs-select" x-model="rule.actions[0].workflow_id">
                                    <option value="" x-text="i18n.workflow_none"></option>
                                    <template x-for="opt in workflowOptions" :key="'wf-' + opt.value">
                                        <option :value="opt.value" x-text="opt.label"></option>
                                    </template>
                                </select>
                                <p class="mt-1 text-xs text-gray-500" x-text="i18n.workflow_help"></p>
                            </div>
                            <div>
                                <label class="vrs-label" x-text="i18n.message"></label>
                                <textarea
                                    class="vrs-input min-h-[96px]"
                                    x-model="rule.actions[0].message"
                                    :placeholder="i18n.message_placeholder"
                                ></textarea>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-4">
                            <button
                                type="button"
                                class="vrs-link"
                                x-show="!hasElse(rule)"
                                @click="addElse(rule)"
                                x-text="i18n.add_else"
                            ></button>
                        </div>
                    </section>

                    {{-- ELSE --}}
                    <section class="vrs-block space-y-3" x-show="hasElse(rule)">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="vrs-badge vrs-badge-else">ELSE</span>
                                <span class="text-sm text-gray-600 dark:text-gray-300" x-text="i18n.else_when"></span>
                            </div>
                            <button type="button" class="text-sm font-medium text-danger-600 hover:underline" @click="removeElse(rule)" x-text="i18n.remove_else"></button>
                        </div>
                        <div class="vrs-action vrs-action--else p-4">
                            <div class="mb-3">
                                <select class="vrs-input vrs-select max-w-xs font-semibold" x-model="rule.else_actions[0].type" @change="onActionTypeChange(rule.else_actions[0])">
                                    <template x-for="opt in actionTypeOptions()" :key="'else-' + opt.value">
                                        <option :value="opt.value" x-text="opt.label"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="mb-3" x-show="rule.else_actions[0].type === 'trigger_workflow'">
                                <label class="vrs-label" x-text="i18n.workflow"></label>
                                <select class="vrs-input vrs-select" x-model="rule.else_actions[0].workflow_id">
                                    <option value="" x-text="i18n.workflow_none"></option>
                                    <template x-for="opt in workflowOptions" :key="'ewf-' + opt.value">
                                        <option :value="opt.value" x-text="opt.label"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="vrs-label" x-text="i18n.message"></label>
                                <textarea class="vrs-input min-h-[72px]" x-model="rule.else_actions[0].message"></textarea>
                            </div>
                        </div>
                    </section>

                    {{-- Execution settings --}}
                    <details class="vrs-settings" open>
                        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-gray-800 dark:text-gray-100" x-text="i18n.settings"></summary>
                        <div class="vrs-settings-body grid gap-4 p-4 sm:grid-cols-2">
                            <div>
                                <label class="vrs-label" x-text="i18n.step"></label>
                                <select class="vrs-input vrs-select" x-model="rule.step">
                                    <option value="" x-text="i18n.step_any"></option>
                                    <template x-for="opt in stepOptions" :key="'step-' + opt.value">
                                        <option :value="opt.value" x-text="opt.label"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="vrs-label" x-text="i18n.evaluate_on"></label>
                                <div class="mt-2 flex flex-col gap-2 text-sm text-gray-700 dark:text-gray-200">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" class="vrs-checkbox rounded" :checked="rule.evaluate_on.includes('on_change')" @change="toggleEval(rule, 'on_change', $event.target.checked)">
                                        <span x-text="i18n.on_change"></span>
                                    </label>
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" class="vrs-checkbox rounded" :checked="rule.evaluate_on.includes('on_submit')" @change="toggleEval(rule, 'on_submit', $event.target.checked)">
                                        <span x-text="i18n.on_submit"></span>
                                    </label>
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" class="vrs-checkbox rounded" :checked="rule.evaluate_on.includes('on_step')" @change="toggleEval(rule, 'on_step', $event.target.checked)">
                                        <span x-text="i18n.on_step"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </details>
                </div>

                {{-- Live Preview & Test --}}
                <aside class="vrs-preview flex flex-col gap-4 p-5 lg:col-span-5">
                    <div class="text-xs font-bold uppercase tracking-wider text-gray-500" x-text="i18n.preview"></div>

                    <template x-if="previewSlots(rule).length === 0">
                        <p class="text-sm text-gray-500" x-text="i18n.empty"></p>
                    </template>

                    <div class="space-y-3" x-show="previewSlots(rule).length">
                        <p class="text-xs text-gray-500" x-text="i18n.preview_help"></p>
                        <template x-for="slot in previewSlots(rule)" :key="rule.id + '-' + slot.id">
                            <label class="block space-y-1">
                                <span class="vrs-label" x-text="slot.label"></span>
                                <template x-if="slot.input === 'checkbox'">
                                    <input type="checkbox" class="fi-checkbox-input" x-model="previewValues[rule.id][slot.id]" @change="runPreview(rule)">
                                </template>
                                <template x-if="slot.input !== 'checkbox'">
                                    <input
                                        :type="slot.input === 'number' ? 'number' : (slot.input === 'date' ? 'date' : 'text')"
                                        class="vrs-input"
                                        x-model="previewValues[rule.id][slot.id]"
                                        @input="runPreview(rule)"
                                    >
                                </template>
                            </label>
                        </template>
                    </div>

                    <div
                        class="vrs-banner px-3 py-3 text-sm"
                        x-show="previewState[rule.id]"
                        :class="previewState[rule.id]?.bannerClass"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold" x-text="previewState[rule.id]?.status"></span>
                            <span
                                class="vrs-match-badge rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide"
                                :class="previewState[rule.id]?.badgeClass"
                                x-text="previewState[rule.id]?.matchBadge"
                            ></span>
                        </div>
                        <p class="mt-1 text-xs opacity-80" x-show="previewState[rule.id]?.branchLabel" x-text="previewState[rule.id]?.branchLabel"></p>
                    </div>

                    <div class="space-y-2" x-show="previewState[rule.id]?.checklist?.length">
                        <div class="text-xs font-bold uppercase tracking-wider text-gray-500" x-text="i18n.checklist"></div>
                        <ul class="space-y-1.5 text-sm">
                            <template x-for="(row, i) in (previewState[rule.id]?.checklist || [])" :key="rule.id + '-ck-' + i">
                                <li class="flex gap-2" :class="row.ok ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300'">
                                    <span class="shrink-0 font-bold" x-text="row.ok ? '✓' : '✗'"></span>
                                    <span>
                                        <span x-text="row.label"></span>
                                        <span class="text-xs opacity-70" x-show="row.actual !== undefined && row.actual !== null && row.actual !== ''" x-text="' (' + (row.actualLabel || i18n.actual) + ': ' + formatActual(row.actual) + ')'"></span>
                                    </span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div class="space-y-2" x-show="previewState[rule.id]?.effect">
                        <div class="text-xs font-bold uppercase tracking-wider text-gray-500" x-text="i18n.rendered_effect"></div>
                        <div
                            class="vrs-effect px-3 py-3 text-sm"
                            :class="previewState[rule.id]?.effect?.boxClass"
                        >
                            <div class="font-semibold" x-text="previewState[rule.id]?.effect?.title"></div>
                            <p class="mt-1 text-sm leading-relaxed opacity-90" x-show="previewState[rule.id]?.effect?.body" x-text="previewState[rule.id]?.effect?.body"></p>
                        </div>
                    </div>

                    <div class="vrs-summary mt-auto p-3 text-xs leading-relaxed text-gray-600 dark:text-gray-300" x-text="summaryFor(rule)"></div>
                </aside>
            </div>
        </div>
    </template>
</div>

<style data-vforms-rules-studio="0.0.10">
/*
 * HIGH-SPECIFICITY scoped borders + spacing (explicit rem + !important).
 * Do NOT rely on Tailwind border-* / p-* / gap-* / space-y-* / mb-* utilities —
 * Filament purge drops them from package Blade views (borders → currentColor black;
 * spacing → flush/cramped layout).
 * Host tip: remove stale published views under resources/views/vendor/vforms/
 * or they shadow this package Blade forever.
 */
.vrs {
    --vrs-border: rgb(229 231 235); /* gray-200 */
    --vrs-border-soft: rgb(243 244 246); /* gray-100 */
    --vrs-border-input: rgb(209 213 219); /* gray-300 */
    --vrs-surface: #fff;
    --vrs-muted: rgb(249 250 251); /* gray-50 */
    --vrs-ring: 0 1px 2px rgb(0 0 0 / 0.05);
    color-scheme: light;
}
.dark .vrs {
    --vrs-border: rgb(255 255 255 / 0.1);
    --vrs-border-soft: rgb(255 255 255 / 0.05);
    --vrs-border-input: rgb(255 255 255 / 0.14);
    --vrs-surface: rgb(17 24 39);
    --vrs-muted: rgb(255 255 255 / 0.05);
    --vrs-ring: 0 1px 2px rgb(0 0 0 / 0.25);
    color-scheme: dark;
}

/* Shells / cards / panels — force soft Filament-like strokes in light mode */
.vrs .vrs-chrome,
.vrs .vrs-shell,
.vrs .vrs-dialog,
.vrs .vrs-condition,
.vrs .vrs-action,
.vrs .vrs-settings,
.vrs .vrs-banner,
.vrs .vrs-effect,
.vrs .vrs-summary {
    border-width: 1px !important;
    border-style: solid !important;
    border-color: rgb(229 231 235) !important; /* light default — never currentColor */
    border-radius: 0.75rem !important;
    background: var(--vrs-surface);
    box-shadow: var(--vrs-ring);
    outline: none !important;
}
.dark .vrs .vrs-chrome,
.dark .vrs .vrs-shell,
.dark .vrs .vrs-dialog,
.dark .vrs .vrs-condition,
.dark .vrs .vrs-action,
.dark .vrs .vrs-settings,
.dark .vrs .vrs-banner,
.dark .vrs .vrs-effect,
.dark .vrs .vrs-summary {
    border-color: rgb(255 255 255 / 0.1) !important;
}
.vrs .vrs-shell { border-radius: 1rem !important; }
.vrs .vrs-shell-header {
    border-bottom-width: 1px !important;
    border-bottom-style: solid !important;
    border-bottom-color: rgb(243 244 246) !important;
    padding: 1rem 1.25rem !important;
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    gap: 0.75rem !important;
}
.dark .vrs .vrs-shell-header {
    border-bottom-color: rgb(255 255 255 / 0.05) !important;
}
.vrs .vrs-chrome {
    padding: 0.625rem 0.75rem !important;
    margin-bottom: 1rem !important;
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    gap: 0.75rem !important;
}
.vrs .vrs-dialog {
    padding: 1.25rem !important;
}
.vrs .vrs-editor {
    border-right: 0 !important;
    padding: 1.25rem !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 2.5rem !important; /* was space-y-10 */
}
@media (min-width: 1024px) {
    .vrs .vrs-editor {
        border-right-width: 1px !important;
        border-right-style: solid !important;
        border-right-color: rgb(243 244 246) !important;
    }
    .dark .vrs .vrs-editor {
        border-right-color: rgb(255 255 255 / 0.05) !important;
    }
}
.vrs .vrs-block {
    display: flex !important;
    flex-direction: column !important;
    gap: 0.75rem !important; /* was space-y-3 */
}
.vrs .vrs-conditions {
    display: flex !important;
    flex-direction: column !important;
    gap: 0.625rem !important; /* was space-y-2.5 */
}
.vrs .vrs-condition {
    background: var(--vrs-muted);
    box-shadow: none !important;
    padding: 0.875rem !important; /* was p-3.5 */
    display: flex !important;
    align-items: stretch !important;
    gap: 0.5rem !important;
}
.vrs .vrs-condition > .grid,
.vrs .vrs-condition .grid.min-w-0 {
    display: grid !important;
    gap: 0.625rem !important; /* was gap-2.5 */
    align-items: end !important;
}
.vrs .vrs-action {
    padding: 1rem !important; /* was p-4 */
}
.vrs .vrs-action > * + * {
    margin-top: 0.75rem !important; /* was mb-3 between action rows */
}
.vrs .vrs-action--then {
    border-color: rgb(221 214 254) !important; /* violet-200 */
    background: rgb(245 243 255 / 0.55);
    box-shadow: none !important;
}
.dark .vrs .vrs-action--then {
    border-color: rgb(167 139 250 / 0.22) !important;
    background: rgb(167 139 250 / 0.06);
}
.vrs .vrs-action--else {
    border-color: rgb(229 231 235) !important;
    background: var(--vrs-muted);
    box-shadow: none !important;
}
.dark .vrs .vrs-action--else {
    border-color: rgb(255 255 255 / 0.1) !important;
}
.vrs .vrs-action-icon {
    display: inline-flex;
    height: 2rem;
    width: 2rem;
    align-items: center;
    justify-content: center;
    border-radius: 0.5rem;
    background: rgb(124 58 237 / 0.12);
    font-size: 0.875rem;
    font-weight: 700;
    color: rgb(109 40 217);
}
.dark .vrs .vrs-action-icon {
    background: rgb(167 139 250 / 0.18);
    color: rgb(196 181 253);
}
.vrs .vrs-logic-toggle {
    border-radius: 0.5rem;
    background: rgb(243 244 246);
    padding: 0.125rem !important;
    display: inline-flex !important;
}
.dark .vrs .vrs-logic-toggle { background: rgb(255 255 255 / 0.1); }
.vrs .vrs-logic-btn {
    color: rgb(107 114 128);
    border-radius: 0.375rem !important;
    padding: 0.25rem 0.625rem !important;
    font-size: 0.75rem !important;
    font-weight: 600 !important;
}
.vrs .vrs-logic-btn.is-active {
    background: #fff;
    color: rgb(3 7 18);
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.06);
}
.dark .vrs .vrs-logic-btn.is-active {
    background: rgb(31 41 55);
    color: #fff;
}
.vrs .vrs-settings { box-shadow: none !important; }
.vrs .vrs-settings > summary {
    cursor: pointer;
    padding: 0.75rem 1rem !important;
    font-size: 0.875rem !important;
    font-weight: 600 !important;
}
.vrs .vrs-settings-body {
    border-top-width: 1px !important;
    border-top-style: solid !important;
    border-top-color: rgb(243 244 246) !important;
    padding: 1rem !important;
    display: grid !important;
    gap: 1rem !important;
}
@media (min-width: 640px) {
    .vrs .vrs-settings-body {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
}
.dark .vrs .vrs-settings-body {
    border-top-color: rgb(255 255 255 / 0.05) !important;
}
.vrs .vrs-preview {
    background: rgb(248 250 252 / 0.9);
    padding: 1.25rem !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 1rem !important;
}
.dark .vrs .vrs-preview { background: rgb(255 255 255 / 0.03); }
.vrs .vrs-summary {
    background: rgb(255 255 255 / 0.85);
    box-shadow: var(--vrs-ring);
    padding: 0.75rem !important;
    margin-top: auto !important;
}
.dark .vrs .vrs-summary { background: rgb(3 7 18 / 0.55); }
.vrs .vrs-banner,
.vrs .vrs-effect {
    padding: 0.75rem !important;
}
.vrs .vrs-dialog { box-shadow: 0 20px 40px rgb(0 0 0 / 0.18); }
.vrs .vrs-banner,
.vrs .vrs-effect { box-shadow: none !important; }
.vrs .vrs-banner--idle {
    border-color: rgb(229 231 235) !important;
    background: var(--vrs-muted);
    color: rgb(75 85 99);
}
.dark .vrs .vrs-banner--idle {
    border-color: rgb(255 255 255 / 0.1) !important;
    color: rgb(209 213 219);
}
.vrs .vrs-banner--ok {
    border-color: rgb(167 243 208) !important;
    background: rgb(236 253 245);
    color: rgb(6 78 59);
}
.dark .vrs .vrs-banner--ok {
    border-color: rgb(52 211 153 / 0.25) !important;
    background: rgb(52 211 153 / 0.1);
    color: rgb(167 243 208);
}
.vrs .vrs-banner--warn {
    border-color: rgb(253 230 138) !important;
    background: rgb(255 251 235);
    color: rgb(120 53 15);
}
.dark .vrs .vrs-banner--warn {
    border-color: rgb(251 191 36 / 0.25) !important;
    background: rgb(251 191 36 / 0.1);
    color: rgb(253 230 138);
}
.vrs .vrs-banner--block {
    border-color: rgb(254 205 211) !important;
    background: rgb(255 241 242);
    color: rgb(136 19 55);
}
.dark .vrs .vrs-banner--block {
    border-color: rgb(251 113 133 / 0.25) !important;
    background: rgb(251 113 133 / 0.1);
    color: rgb(254 205 211);
}
.vrs .vrs-banner--pass {
    border-color: rgb(221 214 254) !important;
    background: rgb(245 243 255);
    color: rgb(76 29 149);
}
.dark .vrs .vrs-banner--pass {
    border-color: rgb(167 139 250 / 0.25) !important;
    background: rgb(167 139 250 / 0.1);
    color: rgb(221 214 254);
}
.vrs .vrs-effect--block {
    border-color: rgb(254 205 211) !important;
    background: rgb(255 241 242);
    color: rgb(76 5 25);
}
.dark .vrs .vrs-effect--block {
    border-color: rgb(251 113 133 / 0.3) !important;
    background: rgb(251 113 133 / 0.1);
    color: rgb(255 228 230);
}
.vrs .vrs-effect--warn {
    border-color: rgb(186 230 253) !important;
    background: rgb(240 249 255);
    color: rgb(12 74 110);
}
.dark .vrs .vrs-effect--warn {
    border-color: rgb(56 189 248 / 0.3) !important;
    background: rgb(56 189 248 / 0.1);
    color: rgb(224 242 254);
}
.vrs .vrs-effect--pass {
    border-color: rgb(221 214 254) !important;
    background: rgb(245 243 255);
    color: rgb(76 29 149);
}
.dark .vrs .vrs-effect--pass {
    border-color: rgb(167 139 250 / 0.3) !important;
    background: rgb(167 139 250 / 0.1);
    color: rgb(237 233 254);
}
.vrs .vrs-match--ok {
    background: rgb(16 185 129 / 0.15);
    color: rgb(4 120 87);
}
.dark .vrs .vrs-match--ok { color: rgb(52 211 153); }
.vrs .vrs-match--idle {
    background: rgb(107 114 128 / 0.15);
    color: rgb(55 65 81);
}
.dark .vrs .vrs-match--idle { color: rgb(209 213 219); }
.vrs .vrs-badge {
    display: inline-flex;
    align-items: center;
    border-radius: 0.375rem;
    padding: 0.15rem 0.5rem;
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 0.04em;
}
.vrs .vrs-badge-if { background: rgb(71 85 105); color: #fff; }
.dark .vrs .vrs-badge-if { background: rgb(148 163 184); color: rgb(15 23 42); }
.vrs .vrs-badge-then { background: #7c3aed; color: #fff; }
.vrs .vrs-badge-else { background: #64748b; color: #fff; }
.vrs .vrs-label {
    display: block;
    margin-bottom: 0.375rem !important;
    padding-left: 0.125rem !important; /* slight inset, not flush to card edge */
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: rgb(107 114 128);
}
.dark .vrs .vrs-label { color: rgb(156 163 175); }
/* Checkbox / eval list spacing inside settings */
.vrs .vrs-settings-body .mt-2,
.vrs .vrs-settings-body .flex.flex-col {
    margin-top: 0.5rem !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 0.5rem !important;
}

/* Nested selects / textareas / inputs — explicit gray-300, never UA/currentColor black */
.vrs .vrs-input,
.vrs select.vrs-input,
.vrs textarea.vrs-input,
.vrs input.vrs-input {
    display: block;
    width: 100%;
    border-radius: 0.5rem !important;
    border-width: 1px !important;
    border-style: solid !important;
    border-color: rgb(209 213 219) !important; /* gray-300 */
    background-color: #fff !important;
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    line-height: 1.4;
    color: #030712;
    box-shadow: none !important;
    outline: none !important;
}
.vrs .vrs-input:focus,
.vrs select.vrs-input:focus,
.vrs textarea.vrs-input:focus,
.vrs input.vrs-input:focus {
    border-color: var(--primary-600, #d97706) !important;
    box-shadow: 0 0 0 1px var(--primary-600, #d97706) !important;
}
.vrs select.vrs-select {
    -webkit-appearance: none;
    appearance: none;
    padding-right: 2.25rem;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%236b7280'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.65rem center;
    background-size: 1rem 1rem;
}
.dark .vrs .vrs-input,
.dark .vrs select.vrs-input,
.dark .vrs textarea.vrs-input,
.dark .vrs input.vrs-input {
    background-color: rgb(24 24 27) !important;
    color: rgb(250 250 250);
    border-color: rgb(255 255 255 / 0.14) !important;
    color-scheme: dark;
}
.dark .vrs select.vrs-select {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%239ca3af'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.65rem center;
    background-size: 1rem 1rem;
}
.dark .vrs select.vrs-input option,
.dark .vrs select.vrs-input optgroup {
    background-color: rgb(24 24 27);
    color: rgb(250 250 250);
}
.vrs .vrs-checkbox {
    border-width: 1px !important;
    border-style: solid !important;
    border-color: rgb(209 213 219) !important;
}
.dark .vrs .vrs-checkbox { border-color: rgb(255 255 255 / 0.2) !important; }
.vrs .vrs-link {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--primary-600, #d97706);
}
.vrs .vrs-link:hover { text-decoration: underline; }
.vrs .vrs-btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    border-radius: 0.5rem;
    border: 0 !important;
    background: var(--primary-600, #d97706);
    padding: 0.45rem 0.75rem;
    font-size: 0.875rem;
    font-weight: 600;
    color: #fff;
}
.vrs .vrs-btn-primary:hover { filter: brightness(1.05); }
.vrs .vrs-btn-ghost {
    border-radius: 0.5rem;
    border: 0 !important;
    padding: 0.45rem 0.75rem;
    font-size: 0.875rem;
    font-weight: 600;
    color: rgb(75 85 99);
}
.dark .vrs .vrs-btn-ghost { color: rgb(209 213 219); }
.vrs .vrs-btn-ghost:hover { background: rgb(243 244 246); }
.dark .vrs .vrs-btn-ghost:hover { background: rgb(255 255 255 / 0.06); }
.vrs .vrs-btn-danger {
    border-radius: 0.5rem;
    border: 0 !important;
    background: rgb(225 29 72);
    padding: 0.45rem 0.75rem;
    font-size: 0.875rem;
    font-weight: 600;
    color: #fff;
}
.vrs .vrs-btn-danger:hover { filter: brightness(1.05); }
.vrs [x-cloak] { display: none !important; }
</style>

<script>
window.vformsRulesStudio = window.vformsRulesStudio || function (cfg) {
  if (typeof cfg === 'string') {
    try {
      const bin = atob(cfg)
      const bytes = Uint8Array.from(bin, (c) => c.charCodeAt(0))
      cfg = JSON.parse(new TextDecoder().decode(bytes))
    } catch (e) {
      cfg = {}
    }
  }
  cfg = cfg || {}
  const noRight = new Set(cfg.noRight || [])
  const i18n = cfg.i18n || {}

  const isBlank = (v) => v === null || v === undefined || v === ''
  const isNumeric = (v) => !isBlank(v) && !Number.isNaN(Number(v))
  const toBool = (v) => {
    if (typeof v === 'boolean') return v
    if (typeof v === 'number') return v !== 0
    if (typeof v === 'string') {
      const s = v.trim().toLowerCase()
      if (['1', 'true', 'yes', 'on'].includes(s)) return true
      if (['0', 'false', 'no', 'off', ''].includes(s)) return false
    }
    return !!v
  }
  const stripToken = (raw) => String(raw ?? '').replace(/^\{\{\s*|\s*\}\}$/g, '').trim()
  const resolveToken = (raw, fields, resolved) => {
    if (raw === null || raw === undefined) return null
    if (typeof raw === 'number' || typeof raw === 'boolean') return raw
    const t = stripToken(raw)
    if (t === '') return ''
    let m = t.match(/^fields\.(.+)$/)
    if (m) return fields[m[1]] ?? null
    m = t.match(/^resolved\.([^.]+)\.meta\.(.+)$/)
    if (m) return resolved[m[1]]?.meta?.[m[2]] ?? null
    m = t.match(/^resolved\.([^.]+)(?:\.value)?$/)
    if (m) {
      const row = resolved[m[1]]
      if (row && typeof row === 'object' && 'value' in row) return row.value
      return row ?? null
    }
    if (Object.prototype.hasOwnProperty.call(fields, t)) return fields[t]
    if (/^-?\d+(\.\d+)?$/.test(t)) return Number(t)
    return raw
  }
  const parseDate = (v) => {
    if (v === null || v === undefined || v === '') return null
    if (typeof v === 'string') {
      const s = v.trim().toLowerCase()
      if (['today', 'now', 'oggi'].includes(s)) {
        const d = new Date()
        d.setHours(0, 0, 0, 0)
        return d
      }
    }
    const d = new Date(v)
    if (Number.isNaN(d.getTime())) return null
    d.setHours(0, 0, 0, 0)
    return d
  }
  const withinUpcoming = (left, right, unit) => {
    const target = parseDate(left)
    if (!target) return false
    const n = Math.max(0, Number(right) || 0)
    const today = new Date()
    today.setHours(0, 0, 0, 0)
    if (target < today) return false
    const horizon = new Date(today)
    if (unit === 'week') horizon.setDate(horizon.getDate() + (n * 7))
    else if (unit === 'month') horizon.setMonth(horizon.getMonth() + n)
    else horizon.setDate(horizon.getDate() + n)
    return target <= horizon
  }
  const compare = (left, op, right) => {
    switch (op) {
      case 'eq': return isNumeric(left) && isNumeric(right) ? Number(left) === Number(right) : String(left) === String(right)
      case 'neq': return !(isNumeric(left) && isNumeric(right) ? Number(left) === Number(right) : String(left) === String(right))
      case 'gt': return isNumeric(left) && Number(left) > Number(right)
      case 'gte': return isNumeric(left) && Number(left) >= Number(right)
      case 'lt': return isNumeric(left) && Number(left) < Number(right)
      case 'lte': return isNumeric(left) && Number(left) <= Number(right)
      case 'is_true': return toBool(left) === true
      case 'is_false': return toBool(left) === false
      case 'is_null': return left === null || left === undefined
      case 'is_not_null': return left !== null && left !== undefined
      case 'is_empty': return isBlank(left) || (Array.isArray(left) && left.length === 0)
      case 'is_not_empty': return !isBlank(left) && !(Array.isArray(left) && left.length === 0)
      case 'contains': {
        const needle = String(right ?? '').trim().toLowerCase()
        return needle !== '' && String(left ?? '').toLowerCase().includes(needle)
      }
      case 'not_contains': {
        const needle = String(right ?? '').trim().toLowerCase()
        return needle === '' ? true : !String(left ?? '').toLowerCase().includes(needle)
      }
      case 'within_days': return withinUpcoming(left, right, 'day')
      case 'within_weeks': return withinUpcoming(left, right, 'week')
      case 'within_months': return withinUpcoming(left, right, 'month')
      case 'not_within_days': return !withinUpcoming(left, right, 'day')
      case 'not_within_weeks': return !withinUpcoming(left, right, 'week')
      case 'not_within_months': return !withinUpcoming(left, right, 'month')
      case 'date_before': {
        const a = parseDate(left); const b = parseDate(right)
        return !!(a && b && a < b)
      }
      case 'date_after': {
        const a = parseDate(left); const b = parseDate(right)
        return !!(a && b && a > b)
      }
      case 'date_on_or_before': {
        const a = parseDate(left); const b = parseDate(right)
        return !!(a && b && a <= b)
      }
      case 'date_on_or_after': {
        const a = parseDate(left); const b = parseDate(right)
        return !!(a && b && a >= b)
      }
      default: return false
    }
  }
  const pickOutcome = (actions) => {
    let severity = 'block'
    let message = ''
    let workflowId = ''
    for (const a of (Array.isArray(actions) ? actions : [])) {
      if (!a || typeof a !== 'object') continue
      if (a.type === 'warn') severity = 'warn'
      else if (a.type === 'trigger_workflow') {
        if (severity === 'block' && !actions.some((x) => x?.type === 'block' || x?.type === 'warn')) {
          severity = 'pass'
        }
        workflowId = String(a.workflow_id || '')
      } else if ((cfg.customActionOptions || []).some(function (o) { return o.value === a.type })) {
        if (severity === 'block') severity = 'pass'
      } else if (a.type === 'block') {
        severity = 'block'
      }
      const msg = String(a.message || '').trim()
      if (msg) message = msg
    }
    // Single primary action model from editor
    const primary = Array.isArray(actions) ? actions[0] : null
    if (primary?.type === 'warn') severity = 'warn'
    if (primary?.type === 'block') severity = 'block'
    if (primary?.type === 'trigger_workflow') severity = 'pass'
    return { severity, message, workflowId }
  }
  const ensureActions = (rule) => {
    if (!Array.isArray(rule.actions) || !rule.actions[0]) {
      rule.actions = [{ type: 'block', message: '', workflow_id: '' }]
    } else {
      rule.actions[0].workflow_id = rule.actions[0].workflow_id ?? ''
      rule.actions[0].message = rule.actions[0].message ?? ''
    }
    if (!Array.isArray(rule.else_actions)) rule.else_actions = []
    if (rule.else_actions[0]) {
      rule.else_actions[0].workflow_id = rule.else_actions[0].workflow_id ?? ''
      rule.else_actions[0].message = rule.else_actions[0].message ?? ''
    }
    if (!rule.conditions) rule.conditions = { operator: 'and', rules: [] }
    if (!Array.isArray(rule.conditions.rules)) rule.conditions.rules = []
    if (!Array.isArray(rule.evaluate_on)) rule.evaluate_on = ['on_change', 'on_submit']
    return rule
  }

  const cloneRule = (rule) => JSON.parse(JSON.stringify(rule ?? {}))
  const rules = (Array.isArray(cfg.rules) ? cfg.rules : []).map((r) => ensureActions(cloneRule(r)))

  return {
    rules,
    openId: rules[0]?.id ?? null,
    deleteConfirmOpen: false,
    fieldOptions: cfg.fieldOptions || [],
    operatorOptions: cfg.operatorOptions || [],
    operatorGroups: cfg.operatorGroups || [],
    valueOptions: cfg.valueOptions || [],
    fieldLabels: cfg.fieldLabels || {},
    schemaFields: cfg.schemaFields || [],
    stepOptions: cfg.stepOptions || [],
    workflowOptions: cfg.workflowOptions || [],
    voodflowEnabled: !!cfg.voodflowEnabled,
    i18n,
    statePath: cfg.statePath,
    livewireId: cfg.livewireId,
    previewValues: {},
    previewState: {},
    editingName: false,
    _persistTimer: null,
    init() {
      this.rules.forEach((r) => {
        if (r.step === null || r.step === undefined) r.step = ''
        this.ensurePreviewValues(r)
        this.runPreview(r)
      })
      this.$watch('rules', () => {
        this.queuePersist()
        const open = this.rule
        if (open) this.runPreview(open)
      }, { deep: true })
      this.$watch('openId', () => { this.editingName = false })
    },
    get rule() {
      return this.rules.find((r) => r.id === this.openId) || null
    },
    startRename() {
      this.editingName = true
      this.$nextTick(() => {
        const el = this.$refs.nameInput
        if (!el) return
        el.focus()
        el.select()
      })
    },
    finishRename() {
      if (!this.editingName) return
      const r = this.rule
      if (r && !String(r.name || '').trim()) {
        r.name = r.id
      }
      this.editingName = false
    },
    onSelectRule() {
      this.editingName = false
      const rule = this.rule
      if (rule) {
        this.ensurePreviewValues(rule)
        this.runPreview(rule)
      }
    },
    queuePersist() {
      clearTimeout(this._persistTimer)
      this._persistTimer = setTimeout(() => this.persistNow(), 120)
    },
    rulesPayload() {
      return JSON.parse(JSON.stringify(this.rules)).map((r) => {
        if (r.step === '') r.step = null
        return r
      })
    },
    persistNow() {
      try {
        const wire = window.Livewire?.find(this.livewireId)
        if (!wire) return
        const payload = this.rulesPayload()
        if (typeof wire.$set === 'function') {
          wire.$set(this.statePath, payload, false)
        } else if (typeof wire.set === 'function') {
          wire.set(this.statePath, payload)
        }
      } catch (e) {
        console.warn('[vforms rules-studio] persist failed', e)
      }
    },
    persist() {
      this.persistNow()
    },
    needsRight(op) { return !noRight.has(String(op || '')) },
    valueLabel(op) {
      const o = String(op || '')
      if (['within_days', 'not_within_days', 'within_weeks', 'not_within_weeks', 'within_months', 'not_within_months'].includes(o)) {
        return i18n.value_days || i18n.value || 'Days (N)'
      }
      return i18n.value || 'Value'
    },
    onActionTypeChange(action) {
      if (!action) return
      if (action.type !== 'trigger_workflow') {
        action.workflow_id = ''
      }
    },
    hasElse(rule) { return Array.isArray(rule?.else_actions) && rule.else_actions.length > 0 },
    formatActual(v) {
      if (typeof v === 'boolean') return v ? 'true' : 'false'
      return String(v)
    },
    addCondition(rule) {
      rule.conditions.rules.push({
        field: this.fieldOptions[0]?.value || '',
        operator: 'lt',
        value: 1,
      })
    },
    addElse(rule) {
      rule.else_actions = [{ type: 'warn', message: '', workflow_id: '' }]
    },
    removeElse(rule) {
      rule.else_actions = []
    },
    toggleEval(rule, key, on) {
      const set = new Set(rule.evaluate_on || [])
      if (on) set.add(key); else set.delete(key)
      rule.evaluate_on = Array.from(set)
    },
    addRule() {
      const id = 'rule_' + Math.random().toString(16).slice(2, 10)
      const rule = ensureActions({
        id,
        name: i18n.new_rule || 'New rule',
        enabled: true,
        conditions: { operator: 'and', rules: [] },
        actions: [{ type: 'block', message: '' }],
        else_actions: [],
        evaluate_on: ['on_change', 'on_submit'],
        step: '',
      })
      this.rules.push(rule)
      this.openId = id
      this.ensurePreviewValues(rule)
      this.persistNow()
    },
    duplicateRule() {
      const src = this.rule
      if (!src) return
      const id = 'rule_' + Math.random().toString(16).slice(2, 10)
      const copy = ensureActions(cloneRule(src))
      copy.id = id
      copy.name = (src.name || src.id) + ' (copy)'
      copy.step = copy.step ?? ''
      this.rules.push(copy)
      this.openId = id
      this.ensurePreviewValues(copy)
      this.runPreview(copy)
      this.persistNow()
    },
    requestDeleteRule() {
      if (!this.rule) return
      this.deleteConfirmOpen = true
    },
    cancelDeleteRule() {
      this.deleteConfirmOpen = false
    },
    confirmDeleteRule() {
      this.deleteConfirmOpen = false
      this.removeSelectedRule()
    },
    removeSelectedRule() {
      const idx = this.rules.findIndex((r) => r.id === this.openId)
      if (idx < 0) return
      this.rules.splice(idx, 1)
      this.openId = this.rules[0]?.id ?? null
      const next = this.rule
      if (next) {
        this.ensurePreviewValues(next)
        this.runPreview(next)
      }
      this.persistNow()
    },
    removeRule(index) {
      const id = this.rules[index]?.id
      this.rules.splice(index, 1)
      if (this.openId === id) this.openId = this.rules[0]?.id ?? null
    },
    actionTypeOptions() {
      const opts = [
        { value: 'block', label: i18n.block || 'Block' },
        { value: 'warn', label: i18n.warn || 'Warn' },
      ]
      if (this.voodflowEnabled) {
        opts.push({ value: 'trigger_workflow', label: i18n.trigger_workflow || 'Trigger workflow' })
      }
      ;(cfg.customActionOptions || []).forEach(function (opt) {
        if (opt && opt.value) opts.push({ value: opt.value, label: opt.label || opt.value })
      })
      return opts
    },
    actionSummary(action) {
      if (!action) return i18n.block || 'block'
      if (action.type === 'warn') return i18n.warn || 'warn'
      const custom = (cfg.customActionOptions || []).find(function (o) { return o.value === action.type })
      if (custom) return custom.label || action.type
      if (action.type === 'trigger_workflow') {
        const wf = this.workflowOptions.find((o) => String(o.value) === String(action.workflow_id || ''))
        const name = wf?.label || action.workflow_id || '…'
        return `${i18n.trigger_workflow || 'workflow'}: ${name}`
      }
      return i18n.block || 'block'
    },
    summaryFor(rule) {
      const parts = (rule.conditions?.rules || []).map((c) => this.conditionLabel(c))
      const join = rule.conditions?.operator === 'or' ? ' OR ' : ' AND '
      const ifPart = parts.length ? parts.join(join) : '…'
      let s = `IF ${ifPart} THEN ${this.actionSummary(rule.actions?.[0])}`
      if (this.hasElse(rule)) {
        s += ` ELSE ${this.actionSummary(rule.else_actions?.[0])}`
      }
      return s
    },
    previewSlots(rule) {
      const fieldsByName = {}
      ;(this.schemaFields || []).forEach((f) => {
        if (f?.name) fieldsByName[f.name] = f
      })
      const slots = []
      const seen = new Set()
      for (const c of (rule.conditions?.rules || [])) {
        const token = String(c.field || '')
        if (!token || seen.has(token)) continue
        seen.add(token)
        const metaMatch = token.match(/\.meta\.([^.}]+)(?:}})?$/)
        const nameMatch = token.match(/\{\{(?:fields|resolved)\.([^.|}]+)/) || token.match(/^([a-zA-Z0-9_]+)$/)
        const name = nameMatch ? nameMatch[1] : ''
        const meta = metaMatch ? metaMatch[1] : null
        const schema = fieldsByName[name] || {}
        const baseLabel = this.fieldLabels[token] || this.fieldLabels[name] || schema.label || name || token
        const label = meta ? `${baseLabel} · ${meta}` : baseLabel
        const op = c.operator || ''
        let input = 'text'
        let def = c.value ?? ''
        if (schema.type === 'checkbox' || ['is_true', 'is_false'].includes(op)) {
          input = 'checkbox'
          def = op === 'is_true'
        } else if (['within_days', 'within_weeks', 'within_months', 'not_within_days', 'not_within_weeks', 'not_within_months', 'date_before', 'date_after', 'date_on_or_before', 'date_on_or_after'].includes(op)) {
          input = 'date'
          const d = new Date()
          d.setDate(d.getDate() + 5)
          def = d.toISOString().slice(0, 10)
        } else if (['lt', 'lte', 'gt', 'gte'].includes(op) || isNumeric(c.value)) {
          input = 'number'
          const th = isNumeric(c.value) ? Number(c.value) : 0
          def = op === 'lt' ? (th > 0 ? th - 1 : 0) : (op === 'gt' ? th + 1 : th)
        }
        slots.push({
          id: token,
          kind: meta ? 'resolved_meta' : (input === 'checkbox' ? 'checkbox' : 'field'),
          record: name,
          meta,
          name,
          label,
          input,
          default: def,
        })
      }
      return slots
    },
    ensurePreviewValues(rule) {
      if (!this.previewValues[rule.id]) this.previewValues[rule.id] = {}
      this.previewSlots(rule).forEach((slot) => {
        if (this.previewValues[rule.id][slot.id] === undefined) {
          this.previewValues[rule.id][slot.id] = slot.default
        }
      })
    },
    conditionLabel(c) {
      const field = this.fieldLabels[c.field] || c.field || '?'
      const op = String(c.operator || '')
      const n = c.value ?? ''
      const fill = (tpl) => String(tpl || '').replaceAll(':field', field).replaceAll(':n', String(n))
      const expiry = {
        within_days: i18n.chk_within_days || ':field expires within :n days',
        within_weeks: i18n.chk_within_weeks || ':field expires within :n weeks',
        within_months: i18n.chk_within_months || ':field expires within :n months',
        not_within_days: i18n.chk_not_within_days || ':field does not expire within :n days',
        not_within_weeks: i18n.chk_not_within_weeks || ':field does not expire within :n weeks',
        not_within_months: i18n.chk_not_within_months || ':field does not expire within :n months',
        date_before: i18n.chk_date_before || ':field is before :n',
        date_after: i18n.chk_date_after || ':field is after :n',
        date_on_or_before: i18n.chk_date_on_or_before || ':field is on or before :n',
        date_on_or_after: i18n.chk_date_on_or_after || ':field is on or after :n',
      }
      if (expiry[op]) return fill(expiry[op])
      const opLabel = this.operatorOptions.find((o) => o.value === op)?.label || op
      if (!this.needsRight(op)) return `${field} ${opLabel}`
      return `${field} ${opLabel} ${n}`
    },
    actualLabelFor(op) {
      const o = String(op || '')
      if (o.startsWith('within_') || o.startsWith('not_within_') || o.startsWith('date_')) {
        return i18n.date || 'date'
      }
      if (['is_true', 'is_false'].includes(o)) {
        return i18n.value || 'value'
      }
      return i18n.actual || 'value'
    },
    runPreview(rule) {
      this.ensurePreviewValues(rule)
      const fields = {}
      const resolved = {}
      this.previewSlots(rule).forEach((slot) => {
        let value = this.previewValues[rule.id][slot.id]
        if (slot.input === 'number' && value !== '' && value !== null && !Number.isNaN(Number(value))) value = Number(value)
        if (slot.kind === 'resolved_meta') {
          if (!resolved[slot.record]) resolved[slot.record] = { value: null, meta: {} }
          resolved[slot.record].meta[slot.meta] = value
        } else if (slot.name) {
          fields[slot.name] = value
        }
      })
      const conditions = rule.conditions?.rules || []
      if (!conditions.length) {
        this.previewState[rule.id] = {
          status: i18n.empty,
          matchBadge: '',
          branchLabel: '',
          checklist: [],
          effect: null,
          bannerClass: 'vrs-banner--idle',
          badgeClass: '',
        }
        return
      }
      const logic = rule.conditions?.operator === 'or' ? 'or' : 'and'
      const checklist = conditions.map((c) => {
        const left = resolveToken(c.field, fields, resolved)
        const right = this.needsRight(c.operator) ? resolveToken(c.value, fields, resolved) : null
        const ok = !!compare(left, String(c.operator || 'eq'), right)
        return {
          ok,
          label: this.conditionLabel(c),
          actual: left,
          actualLabel: this.actualLabelFor(c.operator),
        }
      })
      const matched = logic === 'or' ? checklist.some((r) => r.ok) : checklist.every((r) => r.ok)
      let branch = null
      let outcome = { severity: 'block', message: '' }
      if (matched) {
        branch = 'then'
        outcome = pickOutcome(rule.actions)
      } else if (this.hasElse(rule)) {
        branch = 'else'
        outcome = pickOutcome(rule.else_actions)
      }

      if (!branch) {
        this.previewState[rule.id] = {
          status: i18n.not_triggered,
          matchBadge: i18n.not_matched,
          branchLabel: '',
          checklist,
          effect: null,
          bannerClass: 'vrs-banner--ok',
          badgeClass: 'vrs-match--idle',
        }
        return
      }

      const isWarn = outcome.severity === 'warn'
      const isPass = outcome.severity === 'pass'
      let effectTitle = i18n.effect_block || i18n.blocked
      let boxClass = 'vrs-effect--block'
      if (isWarn) {
        effectTitle = i18n.effect_warn || i18n.warned
        boxClass = 'vrs-effect--warn'
      } else if (isPass) {
        const wf = this.workflowOptions.find((o) => String(o.value) === String(outcome.workflowId || ''))
        effectTitle = `${i18n.trigger_workflow || 'Workflow'}${wf ? ': ' + wf.label : ''}`
        boxClass = 'vrs-effect--pass'
      }
      this.previewState[rule.id] = {
        status: matched ? i18n.triggered : i18n.else_triggered,
        matchBadge: matched ? i18n.matched : i18n.not_matched,
        branchLabel: branch === 'then' ? i18n.then_fired : i18n.else_fired,
        checklist,
        effect: {
          title: effectTitle,
          body: outcome.message || '',
          boxClass,
        },
        bannerClass: matched
          ? 'vrs-banner--ok'
          : (isWarn ? 'vrs-banner--warn' : (isPass ? 'vrs-banner--pass' : 'vrs-banner--block')),
        badgeClass: matched ? 'vrs-match--ok' : 'vrs-match--idle',
      }
    },
  }
}
</script>
