<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

/**
 * Canonical empty schema + documented shape for BuilderForm::$schema.
 *
 * ---------------------------------------------------------------------------
 * ACCESS-LEVEL EXAMPLE (lab booking / badge request)
 * ---------------------------------------------------------------------------
 *
 * fields:
 *   - name: email, type: search, data_source: users-by-email,
 *     data_source_mode: lookup, meta_paths: { access_level: "access_level" }
 *   - name: lab_id, type: select, data_source: labs,
 *     data_source_mode: options, meta_paths: { access_level: "access_level" }
 *
 * checks (on_change when lab_id changes):
 *   left:  {{resolved.email.meta.access_level}}
 *   op:    gte
 *   right: {{resolved.lab_id.meta.access_level}}
 *   on_fail: block
 *
 * On submit: store submission → FormSubmitted → optional Voodflow workflow
 * (mail, document, DB write) using Forms nodes (FormGate / FormLookup / Save).
 * ---------------------------------------------------------------------------
 */
final class FormSchemaDefaults
{
    /**
     * @return array{
     *     fields: list<array<string, mixed>>,
     *     steps: list<array<string, mixed>>,
     *     checks: list<array<string, mixed>>,
     *     settings: array<string, mixed>
     * }
     */
    public static function schema(): array
    {
        return [
            'fields' => [],
            /**
             * Wizard / tab panels. Each: { id, label, description? }.
             * Assign fields via field.step = step.id.
             */
            'steps' => [],
            'checks' => [],
            /**
             * Mid-form action buttons (e.g. “Verify access”).
             * Each: { id, label, check_trigger?, dispatch_event?, success_message?, blocked_message? }
             * Click → /action → FormActionTriggered (Voodflow listens; Forms has no workflow logic).
             */
            'actions' => [],
            'settings' => self::settings(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function settings(): array
    {
        return [
            'store_submissions' => true,
            'honeypot' => true,
            'honeypot_field' => '_gotcha',
            'success_message' => 'Thank you. Your submission was received.',
            'error_message' => 'We could not process this form. Please check the fields and try again.',
            'blocked_message' => 'You cannot continue with the current values.',
            'submit_label' => 'Submit',
            /** Plain-text intro above fields (use VoodBuilder text blocks for rich copy around the form). */
            'intro_text' => '',
            'outro_text' => '',
            /**
             * none | steps | tabs — Filament-like navigation over schema.steps.
             * @see FormComposableArchitecture
             */
            'navigation' => FormComposableArchitecture::NAV_NONE,
            /**
             * schema = FormRenderer HTML; canvas = page-editor composition (roadmap).
             */
            'layout_mode' => FormComposableArchitecture::LAYOUT_SCHEMA,
            /** fire FormSubmitted even when store_submissions is false */
            'dispatch_event' => true,
            /** when set, preferred over BuilderForm::$workflow_id */
            'workflow_id' => null,
            /**
             * Show this form as a GrapesJS block and allow public front runtime.
             * Off = admin/backend only (not in editor, public API returns 404).
             */
            'available_in_editor' => true,
            /**
             * Allow authenticated staff to fill this form in Filament admin.
             */
            'fillable_in_admin' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function field(string $name = 'field', string $type = 'text'): array
    {
        return [
            'name' => $name,
            'type' => $type,
            'label' => ucfirst(str_replace('_', ' ', $name)),
            'placeholder' => '',
            /** Caption under the control (didactic / helper text). */
            'help' => '',
            /**
             * Grid width:
             * full | half | third | two_thirds — put two "half" fields in a row.
             */
            'width' => 'full',
            /** Matches schema.steps[].id when navigation is steps/tabs. */
            'step' => null,
            'required' => false,
            'default' => null,
            /** static options when no data_source (select) */
            'options' => [],
            /**
             * DataSource slug or uuid.
             * Modes:
             *   options — load list for select
             *   lookup  — resolve single record from typed value (email / matricola)
             *   search  — typeahead query against the source
             */
            'data_source' => null,
            'data_source_mode' => null,
            /** map API response paths into resolved[field].meta */
            'meta_paths' => [],
            'value_path' => 'value',
            'label_path' => 'label',
            'validation' => [],
            'step' => null,
            'attrs' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function check(string $id = 'check'): array
    {
        return [
            'id' => $id,
            'label' => $id,
            'when' => 'on_submit',
            'trigger_fields' => [],
            'logic' => 'and',
            'rules' => [
                // ['left' => '{{resolved.email.meta.access_level}}', 'operator' => 'gte', 'right' => '{{resolved.lab_id.meta.access_level}}'],
            ],
            'on_fail' => 'block', // block | warn
            'message' => 'Condition not met.',
        ];
    }
}
