<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Tailwind utility strings for generated form markup.
 *
 * Keep every Tailwind class as a full string literal so `@source` can scan this file
 * (VoodBuilder theme / Filament admin theme). Semantic `.vforms-*` classes are appended
 * so {@see FormChromeCss} keeps buttons/checkboxes visible when utilities are missing
 * (e.g. Filament Fill forms without FormTailwind in the theme `@source` list).
 */
final class FormTailwind
{
    public const FORM = 'vforms-form block w-full box-border text-slate-900 text-sm leading-snug';

    public const GRID = 'vforms-form-grid grid grid-cols-1 md:grid-cols-6 gap-4 m-0 w-full';

    public const FIELD = 'vforms-form-field min-w-0 flex flex-col items-stretch gap-0';

    public const FIELD_FULL = 'vforms-form-field--full col-span-1 md:col-span-6 w-full';

    public const FIELD_HALF = 'vforms-form-field--half col-span-1 md:col-span-3 w-full';

    public const FIELD_THIRD = 'vforms-form-field--third col-span-1 md:col-span-2 w-full';

    public const FIELD_TWO_THIRDS = 'vforms-form-field--two_thirds col-span-1 md:col-span-4 w-full';

    public const FIELD_HIDDEN = 'vforms-form-field--hidden hidden';

    public const LABEL = 'vforms-form-label block w-full mb-1.5 font-semibold text-slate-900';

    public const REQ = 'vforms-form-req text-red-500';

    public const CONTROL = 'vforms-form-control block w-full border border-slate-300 rounded-lg bg-white px-3 py-2.5 text-inherit focus:outline focus:outline-2 focus:outline-sky-400 focus:outline-offset-1';

    public const CHECKBOX_INPUT = 'vforms-checkbox-input size-4 rounded border-slate-300 text-sky-600 focus:ring-2 focus:ring-sky-600';

    public const RADIO_INPUT = 'vforms-radio-input size-4 border-slate-300 text-sky-600 focus:ring-2 focus:ring-sky-600';

    /** Tailwind UI “list with description”: control left, label + hint right. */
    public const CHECK_ROW = 'vforms-check-row relative flex gap-x-3 w-full max-w-full';

    public const CHECK_CONTROL = 'vforms-check-control flex h-6 shrink-0 items-center';

    public const CHECK_COPY = 'vforms-check-copy text-sm/6 min-w-0 flex-1';

    public const CHECK_LABEL = 'vforms-check-label font-medium text-slate-900';

    public const CHECK_DESCRIPTION = 'vforms-check-description text-slate-500';

    public const HELP = 'vforms-form-help block w-full m-0 mt-1.5 text-xs text-slate-500';

    public const FIELD_ERROR = 'vforms-form-field-error block w-full m-0 mt-1.5 text-xs text-red-700';

    public const FIELD_ERROR_OK = 'vforms-form-field-error block w-full m-0 mt-1.5 text-xs text-green-700';

    public const VERIFY_STATUS = 'vforms-form-verify-status block w-full m-0 mt-1.5 text-xs text-slate-500';

    public const INTRO = 'vforms-form-intro m-0 mb-4 text-slate-600';

    public const OUTRO = 'vforms-form-outro m-0 mt-4 text-slate-600';

    public const HEADING = 'vforms-form-heading m-0 text-base font-bold text-slate-900';

    public const ACTIONS = 'vforms-form-actions flex flex-wrap gap-3 mt-5 items-center w-full';

    public const BTN = 'vforms-form-btn appearance-none border border-transparent rounded-lg px-4 py-2.5 font-semibold cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed';

    public const BTN_PRIMARY = 'vforms-form-btn vforms-form-btn--primary appearance-none border border-transparent rounded-lg px-4 py-2.5 font-semibold cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed bg-sky-600 text-white hover:bg-sky-700';

    public const BTN_GHOST = 'vforms-form-btn vforms-form-btn--ghost appearance-none border border-slate-300 rounded-lg px-4 py-2.5 font-semibold cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed bg-slate-200 text-slate-900 hover:bg-slate-300';

    public const MESSAGE = 'vforms-form-message mt-3 text-sm';

    public const MESSAGE_OK = 'vforms-form-message mt-3 text-sm text-green-700';

    public const MESSAGE_ERROR = 'vforms-form-message mt-3 text-sm text-red-700';

    public const HONEYPOT = 'vforms-form-honeypot absolute -left-[9999px] h-px w-px overflow-hidden';

    public const TABS = 'vforms-form-tabs flex flex-wrap gap-2 m-0 mb-4 w-full';

    public const TAB = 'vforms-form-tab appearance-none border border-slate-300 bg-white rounded-full px-3.5 py-1.5 cursor-pointer text-sm text-slate-700';

    public const TAB_ACTIVE = 'vforms-form-tab is-active appearance-none border border-sky-600 bg-sky-600 rounded-full px-3.5 py-1.5 cursor-pointer text-sm text-white';

    public const STEPS = 'vforms-form-steps flex flex-wrap gap-3 list-none m-0 mb-4 p-0 w-full';

    public const STEP = 'vforms-form-step flex items-center gap-1.5 text-xs text-slate-500';

    public const STEP_ACTIVE = 'vforms-form-step is-active flex items-center gap-1.5 text-xs text-sky-600 font-semibold';

    public const STEP_INDEX = 'vforms-form-step__index inline-flex size-5 items-center justify-center rounded-full bg-slate-200 text-[11px] text-slate-700';

    public const STEP_INDEX_ACTIVE = 'vforms-form-step__index inline-flex size-5 items-center justify-center rounded-full bg-sky-600 text-[11px] text-white';

    public const PANEL = 'vforms-form-panel block w-full';

    public const PANEL_DESC = 'vforms-form-panel__desc m-0 mb-4 text-xs text-slate-500';

    public const VERIFY_ROW = 'vforms-form-verify flex gap-2 items-stretch w-full';

    public const RADIOS = 'vforms-form-radios flex flex-col gap-1.5 w-full';

    public const TAGS = 'vforms-tags flex flex-col gap-2 w-full';

    public const TAGS_CHIPS = 'vforms-tags__chips flex flex-wrap gap-1.5 min-h-0';

    public const TAGS_CHIP = 'vforms-tags__chip inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-sky-100 text-sky-900 text-xs';

    public const TAGS_CHIP_REMOVE = 'vforms-tags__chip-remove appearance-none border-0 bg-transparent text-inherit cursor-pointer p-0 leading-none';

    public const TAGS_VALUES = 'vforms-tags__values hidden';

    public const TYPEAHEAD = 'vforms-typeahead relative w-full';

    public const TYPEAHEAD_LIST = 'vforms-typeahead__list absolute z-40 left-0 right-0 top-[calc(100%+0.25rem)] m-0 p-1 list-none max-h-64 overflow-auto border border-slate-300 rounded-lg bg-white shadow-lg';

    public const TYPEAHEAD_OPTION = 'vforms-typeahead__option block w-full text-left border-0 bg-transparent rounded-md px-2.5 py-1.5 text-sm text-inherit cursor-pointer hover:bg-sky-100 hover:text-sky-900';

    public const TYPEAHEAD_OPTION_ACTIVE = 'vforms-typeahead__option is-active block w-full text-left border-0 bg-sky-100 rounded-md px-2.5 py-1.5 text-sm text-sky-900 cursor-pointer';

    public const TYPEAHEAD_EMPTY = 'vforms-typeahead__empty px-2.5 py-2 text-xs text-slate-500';

    public const SIGNATURE = 'vforms-form-signature flex flex-col gap-2 w-full';

    public const SIGNATURE_CANVAS = 'vforms-form-signature__canvas border border-slate-300 rounded-lg bg-white touch-none max-w-full';

    public const EDITOR_HINT = 'vforms-form-editor-hint block w-full m-0 mt-1.5 text-xs text-slate-500';

    public const HTML_BLOCK = 'vforms-form-html w-full text-sm text-slate-700';

    public const COMPARISON_LIST = 'vforms-comparison-list w-full m-0 p-0 list-none flex flex-col gap-2';

    public const COMPARISON_ROW = 'vforms-comparison-row flex gap-3 items-start rounded-lg border px-3 py-2.5 text-sm';

    public const COMPARISON_ROW_PASS = 'vforms-comparison-row vforms-comparison-row--pass flex gap-3 items-start rounded-lg border border-green-200 bg-green-50 px-3 py-2.5 text-sm text-green-900';

    public const COMPARISON_ROW_FAIL = 'vforms-comparison-row vforms-comparison-row--fail flex gap-3 items-start rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm text-red-900';

    public const COMPARISON_EMPTY = 'vforms-comparison-empty m-0 text-sm text-slate-500';

    /**
     * @return string Tailwind classes for field grid span from schema width.
     */
    public static function fieldWidth(string $width): string
    {
        return match ($width) {
            'half' => self::FIELD_HALF,
            'third' => self::FIELD_THIRD,
            'two_thirds' => self::FIELD_TWO_THIRDS,
            default => self::FIELD_FULL,
        };
    }

    public static function fieldWrap(string $width): string
    {
        return trim(self::FIELD.' '.self::fieldWidth($width));
    }
}
