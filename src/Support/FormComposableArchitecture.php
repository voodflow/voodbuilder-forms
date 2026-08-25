<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * ---------------------------------------------------------------------------
 * COMPOSABLE FORMS — target architecture (editor + schema)
 * ---------------------------------------------------------------------------
 *
 * Two layers stay deliberately separate:
 *
 * 1) FIELD REGISTRY (schema.fields) — source of truth for name, type,
 *    validation, data_source, meta_paths. Owned by Forms admin. Stable IDs.
 *
 * 2) LAYOUT SURFACE — how fields are arranged for humans:
 *    - layout_mode=schema  → FormRenderer builds HTML from schema (today).
 *    - layout_mode=canvas  → VoodBuilder page HTML owns composition; each
 *      control is a page-editor component tagged data-vforms-field="{name}" that
 *      binds to the registry. Free text, columns, images sit beside fields.
 *
 * Navigation (Filament-like):
 *    - navigation=none  → single page
 *    - navigation=steps → wizard (schema.steps[] + field.step)
 *    - navigation=tabs  → tabbed panels (same steps[] used as tabs)
 *
 * Runtime always reads the registry for lookup/check/submit. Canvas HTML is
 * never the authority for validation or API binding — only for presentation.
 *
 * Migration path:
 *   A. schema mode with steps/tabs + width (this iteration)
 *   B. "Expand in editor" action: materialize field components on canvas
 *   C. canvas mode default; sync missing fields as orphans in admin
 * ---------------------------------------------------------------------------
 */
final class FormComposableArchitecture
{
    public const LAYOUT_SCHEMA = 'schema';

    public const LAYOUT_CANVAS = 'canvas';

    public const NAV_NONE = 'none';

    public const NAV_STEPS = 'steps';

    public const NAV_TABS = 'tabs';

    /** Compact numbered pills (legacy). */
    public const STEPS_STYLE_SIMPLE = 'simple';

    /** Connected progress with checkmarks (Tailwind UI–like). */
    public const STEPS_STYLE_PROGRESS = 'progress';

    /** Large numbered circles with connecting line. */
    public const STEPS_STYLE_CIRCLES = 'circles';

    /** Clear the form and return to the first step after success. */
    public const AFTER_SUBMIT_RESET = 'reset';

    /** Keep the current view; disable submit, back, and inputs. */
    public const AFTER_SUBMIT_LOCK = 'lock';

    /** Navigate to redirect_url / thank_you_page after success. */
    public const AFTER_SUBMIT_REDIRECT = 'redirect';

    /**
     * @return array<string, string>
     */
    public static function layoutModeOptions(): array
    {
        return [
            self::LAYOUT_SCHEMA => FormsLang::get('fields.layout_schema', 'Automatic (from admin schema)'),
            self::LAYOUT_CANVAS => FormsLang::get('fields.layout_canvas', 'Composable (page editor) — coming next'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function navigationOptions(): array
    {
        return [
            self::NAV_NONE => FormsLang::get('fields.nav_none', 'Single page'),
            self::NAV_STEPS => FormsLang::get('fields.nav_steps', 'Steps (wizard)'),
            self::NAV_TABS => FormsLang::get('fields.nav_tabs', 'Tabs'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function stepsStyleOptions(): array
    {
        return [
            self::STEPS_STYLE_PROGRESS => FormsLang::get('fields.steps_style_progress', 'Progress (checkmarks)'),
            self::STEPS_STYLE_CIRCLES => FormsLang::get('fields.steps_style_circles', 'Circles (numbered)'),
            self::STEPS_STYLE_SIMPLE => FormsLang::get('fields.steps_style_simple', 'Simple (compact)'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function afterSubmitOptions(): array
    {
        return [
            self::AFTER_SUBMIT_RESET => FormsLang::get('fields.after_submit_reset', 'Reset form (back to step 1)'),
            self::AFTER_SUBMIT_LOCK => FormsLang::get('fields.after_submit_lock', 'Lock form (no further edits)'),
            self::AFTER_SUBMIT_REDIRECT => FormsLang::get('fields.after_submit_redirect', 'Redirect / thank-you page'),
        ];
    }
}
