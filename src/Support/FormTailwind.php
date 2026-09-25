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
    /** Inherit section typography from the builder (no rem text-* lock). */
    public const FORM = 'vforms-form block w-full box-border text-vp-text-1 text-inherit leading-relaxed';

    public const GRID = 'vforms-form-grid grid grid-cols-1 md:grid-cols-6 gap-5 m-0 w-full';

    public const FIELD = 'vforms-form-field min-w-0 flex flex-col items-stretch gap-2';

    public const FIELD_FULL = 'vforms-form-field--full col-span-1 md:col-span-6 w-full';

    public const FIELD_HALF = 'vforms-form-field--half col-span-1 md:col-span-3 w-full';

    public const FIELD_THIRD = 'vforms-form-field--third col-span-1 md:col-span-2 w-full';

    public const FIELD_TWO_THIRDS = 'vforms-form-field--two_thirds col-span-1 md:col-span-4 w-full';

    public const FIELD_HIDDEN = 'vforms-form-field--hidden hidden';

    public const LABEL = 'vforms-form-label block w-full m-0 font-semibold text-vp-text-1';

    public const REQ = 'vforms-form-req text-red-500';

    /** Border + fill utilities so inputs stay visible even when chrome CSS is skipped (editor). */
    public const CONTROL = 'vforms-form-control block w-full min-h-11 rounded-lg border border-solid border-vp-divider bg-vp-bg-elv px-3 py-2.5 text-inherit focus:outline focus:outline-2 focus:outline-offset-1 focus:border-vp-brand-2';

    /** Read-only info box — tint comes from FormChromeCss / VoodbuilderThemeBridge tokens. */
    public const CONTROL_INFO = 'vforms-form-control vforms-form-control--info block w-full min-h-11 rounded-lg border border-solid border-vp-divider bg-vp-bg-elv px-3 py-2.5 font-medium focus:outline-none resize-none';

    public const FIELD_INFO = 'vforms-form-field--info';

    public const CHECKBOX_INPUT = 'vforms-checkbox-input size-4 rounded border-vp-divider text-vp-brand-2 focus:ring-2 focus:ring-vp-brand-2';

    public const RADIO_INPUT = 'vforms-radio-input size-4 border-vp-divider text-vp-brand-2 focus:ring-2 focus:ring-vp-brand-2';

    /** Tailwind UI “list with description”: control left, label + hint right. */
    public const CHECK_ROW = 'vforms-check-row relative flex gap-x-3 w-full max-w-full';

    public const CHECK_CONTROL = 'vforms-check-control flex h-6 shrink-0 items-center';

    public const CHECK_COPY = 'vforms-check-copy min-w-0 flex-1 leading-normal';

    public const CHECK_LABEL = 'vforms-check-label font-medium text-vp-text-1';

    public const CHECK_DESCRIPTION = 'vforms-check-description text-vp-text-2';

    public const HELP = 'vforms-form-help block w-full m-0 text-vp-text-2';

    public const FIELD_ERROR = 'vforms-form-field-error block w-full m-0 text-red-700';

    public const FIELD_ERROR_OK = 'vforms-form-field-error block w-full m-0 text-green-700';

    public const VERIFY_STATUS = 'vforms-form-verify-status block w-full m-0 text-vp-text-2';

    public const INTRO = 'vforms-form-intro m-0 mb-5 text-vp-text-2';

    public const OUTRO = 'vforms-form-outro m-0 mt-5 text-vp-text-2';

    public const HEADING = 'vforms-form-heading m-0 font-bold text-vp-text-1';

    public const ACTIONS = 'vforms-form-actions flex flex-wrap gap-3 mt-6 items-center w-full';

    public const BTN = 'vforms-form-btn appearance-none border border-transparent rounded-lg px-4 py-2.5 font-semibold cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed';

    public const BTN_PRIMARY = 'vforms-form-btn vforms-form-btn--primary appearance-none border border-transparent rounded-lg px-4 py-2.5 font-semibold cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed text-white';

    public const BTN_GHOST = 'vforms-form-btn vforms-form-btn--ghost appearance-none border rounded-lg px-4 py-2.5 font-semibold cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed';

    public const MESSAGE = 'vforms-form-message vforms-form-message--box mt-4';

    public const MESSAGE_OK = 'vforms-form-message vforms-form-message--box mt-4 text-green-800';

    public const MESSAGE_ERROR = 'vforms-form-message vforms-form-message--box mt-4 text-red-800';

    public const MESSAGE_INFO = 'vforms-form-message vforms-form-message--box mt-4 text-blue-800';

    public const MESSAGE_BLOCKED = 'vforms-form-message vforms-form-message--box mt-4 text-amber-900';

    public const RESULT = 'vforms-form-result';

    public const RESULT_HEADER = 'vforms-form-result__header';

    public const RESULT_ICON = 'vforms-form-result__icon';

    public const RESULT_TITLE = 'vforms-form-result__title';

    public const RESULT_BODY = 'vforms-form-result__body';

    public const RESULT_MESSAGE = 'vforms-form-result__message';

    public const RESULT_META = 'vforms-form-result__meta';

    public const RESULT_LOCKED = 'vforms-form-result__locked';

    public const RESULT_ACTIONS = 'vforms-form-result__actions';

    public const RESULT_AGAIN = 'vforms-form-result__again vforms-form-btn vforms-form-btn--primary appearance-none border border-transparent rounded-lg px-4 py-2.5 font-semibold cursor-pointer text-white';

    public const HONEYPOT = 'vforms-form-honeypot absolute -left-[9999px] h-px w-px overflow-hidden';

    public const TABS = 'vforms-form-tabs flex flex-wrap gap-2 m-0 mb-5 w-full';

    public const TAB = 'vforms-form-tab appearance-none border border-vp-divider bg-vp-bg-elv rounded-full px-3.5 py-1.5 cursor-pointer text-vp-text-2';

    public const TAB_ACTIVE = 'vforms-form-tab is-active appearance-none border border-vp-brand-2 bg-vp-brand-2 rounded-full px-3.5 py-1.5 cursor-pointer text-white';

    /**
     * Stepper chrome is owned by {@see FormChromeCss} variants (progress/circles/simple).
     * Keep markup semantic-only so host Tailwind utilities cannot fight the chosen style
     * (FOUC: round pills → flat list when utilities load after chrome CSS).
     */
    public const STEPS = 'vforms-form-steps';

    public const STEP = 'vforms-form-step';

    public const STEP_ACTIVE = 'vforms-form-step is-active';

    public const STEP_INDEX = 'vforms-form-step__index';

    public const STEP_INDEX_ACTIVE = 'vforms-form-step__index';

    public const PANEL = 'vforms-form-panel block w-full';

    public const PANEL_DESC = 'vforms-form-panel__desc m-0 mb-5 text-vp-text-2';

    public const VERIFY_ROW = 'vforms-form-verify flex flex-nowrap gap-2 items-stretch w-full min-w-0';

    public const RADIOS = 'vforms-form-radios flex flex-row flex-nowrap gap-3 w-full overflow-x-auto';

    public const TAGS = 'vforms-tags flex flex-col gap-2 w-full';

    public const TAGS_CHIPS = 'vforms-tags__chips flex flex-wrap gap-1.5 min-h-0';

    public const TAGS_CHIP = 'vforms-tags__chip inline-flex items-center gap-1.5 px-2 py-1 rounded-md font-medium bg-vp-gray-soft text-vp-brand-1 border border-vp-divider';

    public const TAGS_CHIP_REMOVE = 'vforms-tags__chip-remove appearance-none border-0 bg-transparent text-vp-brand-1/70 hover:text-vp-brand-1 cursor-pointer p-0 leading-none';

    public const TAGS_VALUES = 'vforms-tags__values hidden';

    public const TYPEAHEAD = 'vforms-typeahead relative w-full';

    public const TYPEAHEAD_LIST = 'vforms-typeahead__list absolute z-40 left-0 right-0 top-[calc(100%+0.25rem)] m-0 p-1 list-none max-h-64 overflow-auto border border-vp-divider rounded-lg bg-vp-bg-elv shadow-lg';

    public const TYPEAHEAD_OPTION = 'vforms-typeahead__option block w-full text-left border-0 bg-transparent rounded-md px-2.5 py-1.5 text-inherit cursor-pointer';

    public const TYPEAHEAD_OPTION_ACTIVE = 'vforms-typeahead__option is-active block w-full text-left border-0 rounded-md px-2.5 py-1.5 cursor-pointer';

    public const TYPEAHEAD_EMPTY = 'vforms-typeahead__empty px-2.5 py-2 text-vp-text-2';

    public const SIGNATURE = 'vforms-form-signature flex flex-col gap-2 w-full';

    public const SIGNATURE_CANVAS = 'vforms-form-signature__canvas border border-vp-divider rounded-lg bg-vp-bg-elv touch-none max-w-full';

    public const EDITOR_HINT = 'vforms-form-editor-hint block w-full m-0 text-vp-text-2';

    public const HTML_BLOCK = 'vforms-form-html w-full text-vp-text-2';

    public const COMPARISON_LIST = 'vforms-comparison-list w-full overflow-x-auto';

    public const COMPARISON_TABLE = 'vforms-comparison-table w-full border-collapse text-left';

    public const COMPARISON_THEAD = 'vforms-comparison-thead border-b border-vp-divider font-semibold uppercase tracking-wide text-vp-text-2';

    public const COMPARISON_TH = 'vforms-comparison-th px-3 py-2 font-semibold';

    public const COMPARISON_TD = 'vforms-comparison-td px-3 py-2.5 align-middle text-vp-text-1';

    public const COMPARISON_ROW_PASS = 'vforms-comparison-row vforms-comparison-row--pass border-b border-vp-divider bg-green-50/60';

    public const COMPARISON_ROW_FAIL = 'vforms-comparison-row vforms-comparison-row--fail border-b border-vp-divider bg-red-50/60';

    public const COMPARISON_ROW_BYPASS = 'vforms-comparison-row vforms-comparison-row--bypass border-b border-vp-divider bg-amber-50/70';

    public const COMPARISON_RESULT_PASS = 'vforms-comparison-result vforms-comparison-result--pass font-medium text-green-800';

    public const COMPARISON_RESULT_FAIL = 'vforms-comparison-result vforms-comparison-result--fail font-medium text-red-800';

    public const COMPARISON_RESULT_BYPASS = 'vforms-comparison-result vforms-comparison-result--bypass font-medium text-amber-800';

    public const COMPARISON_EMPTY = 'vforms-comparison-empty vforms-form-message--box m-0 text-blue-800';

    /** @deprecated kept for list display mode */
    public const COMPARISON_ROW = 'vforms-comparison-row flex gap-3 items-start rounded-lg border px-3 py-2.5';

    public const REPEATER = 'vforms-repeater flex flex-col gap-3 w-full';

    public const REPEATER_ROWS = 'vforms-repeater__rows flex flex-col gap-3';

    public const REPEATER_ROW = 'vforms-repeater__row rounded-lg border border-solid border-vp-divider bg-vp-bg-elv p-3 flex flex-col gap-3';

    public const REPEATER_ROW_HEAD = 'vforms-repeater__row-head flex items-center justify-between gap-2';

    public const REPEATER_ROW_TITLE = 'vforms-repeater__row-title text-sm font-semibold text-vp-text-1';

    public const REPEATER_SUBGRID = 'vforms-repeater__subgrid grid grid-cols-1 md:grid-cols-2 gap-3';

    public const REPEATER_SUBFIELD = 'vforms-repeater__subfield flex flex-col gap-1';

    public const REPEATER_ADD = 'vforms-repeater__add self-start';

    public const REPEATER_REMOVE = 'vforms-repeater__remove';

    /**
     * Read-only computed value — same chrome as a normal text control (white bg + divider border).
     */
    public const CALCULATED = 'vforms-calculated vforms-form-control block w-full min-h-11 rounded-lg border border-solid border-vp-divider bg-vp-bg-elv px-3 py-2.5 font-medium text-vp-text-1 cursor-default';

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
        return trim(self::FIELD . ' ' . self::fieldWidth($width));
    }
}
