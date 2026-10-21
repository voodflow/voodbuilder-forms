<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Support\Captcha\CaptchaVerifier;
use Voodflow\Vforms\Support\Mail\AutoReplyDispatcher;
use Voodflow\Vforms\Support\Prefill\FormPrefill;
use Voodflow\Vforms\Support\Webhooks\FormWebhookDispatcher;

/**
 * Canonical empty schema + documented shape for Form::$schema.
 *
 * ---------------------------------------------------------------------------
 * ACCESS-LEVEL EXAMPLE (lab booking / badge request)
 * ---------------------------------------------------------------------------
 *
 * fields:
 *   - name: email, type: verify, data_source: users-by-email,
 *     data_source_mode: lookup, verify_label: "Check",
 *     meta_paths: { access_level: "access_level" }
 *   - name: labs, type: tags, data_source: labs,
 *     data_source_mode: options, meta_paths: { required_level: "required_level" }
 *   - name: continue_anyway, type: checkbox
 *
 * rules (AST, on_change + on_submit by default):
 *   IF training_level < 1 AND continue_anyway is_false
 *   THEN block + message
 *
 * On submit: store submission → FormSubmitted → optional Voodflow workflow
 * when that companion is installed (mail, document, DB write).
 * ---------------------------------------------------------------------------
 */
final class FormSchemaDefaults
{
    /**
     * @return array{
     *     fields: list<array<string, mixed>>,
     *     steps: list<array<string, mixed>>,
     *     rules: list<array<string, mixed>>,
     *     meta: array<string, mixed>,
     *     actions: list<array<string, mixed>>,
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
            /**
             * Gate rules AST: IF conditions → THEN actions.
             *
             * @see FormRuleAst
             */
            'rules' => [],
            /**
             * Editor-only metadata (not used by CheckEngine).
             * checks_flow: experimental ReactFlow canvas { version, nodes, edges, viewport }.
             */
            'meta' => [
                'checks_flow' => null,
            ],
            /**
             * Mid-form action buttons (e.g. “Verify access”).
             * Each: { id, label, check_trigger?, dispatch_event?, success_message?, blocked_message? }
             * Click → /action → FormActionTriggered (host / optional Voodflow listeners).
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
            /**
             * After a successful submit (pro-form style):
             *   reset    — show success result panel; “Submit another” clears and reopens the form
             *   lock     — show success result panel and keep the form locked (no further edits)
             *   redirect — navigate to redirect_url or thank_you_page
             *
             * @see FormComposableArchitecture::AFTER_SUBMIT_*
             * @see AfterSubmitRedirect
             */
            'after_submit' => FormComposableArchitecture::AFTER_SUBMIT_RESET,
            /** Absolute http(s) URL or same-origin path (/thanks). Used when after_submit=redirect. */
            'redirect_url' => '',
            /** Optional path/slug fallback when redirect_url is empty (e.g. /thank-you). */
            'thank_you_page' => '',
            'submit_label' => 'Submit',
            /**
             * Optional form icon (Heroicon enum value, e.g. o-clipboard-document-list).
             *
             * @see FormIcons
             */
            'icon' => FormIcons::DEFAULT_FORM,
            /** Plain-text intro above fields. */
            'intro_text' => '',
            'outro_text' => '',
            /**
             * none | steps | tabs — Filament-like navigation over schema.steps.
             *
             * @see FormComposableArchitecture
             */
            'navigation' => FormComposableArchitecture::NAV_NONE,
            /**
             * Wizard chrome when navigation=steps: progress | circles | simple
             *
             * @see FormComposableArchitecture::stepsStyleOptions()
             */
            'steps_style' => FormComposableArchitecture::STEPS_STYLE_PROGRESS,
            /**
             * Optional CSS injected after FormChromeCss (hooks: .vforms-form-steps--*).
             */
            'custom_css' => '',
            /**
             * schema = FormRenderer HTML; canvas = page-editor composition (roadmap).
             */
            'layout_mode' => FormComposableArchitecture::LAYOUT_SCHEMA,
            /** fire FormSubmitted even when store_submissions is false */
            'dispatch_event' => true,
            /** when set, preferred over Form::$workflow_id (Voodflow only) */
            'workflow_id' => null,
            /**
             * Show this form on the public front (and as an editor block when
             * VoodBuilder is present). Off = admin/backend only.
             */
            'available_in_editor' => true,
            /**
             * Allow authenticated staff to fill this form in Filament admin.
             */
            'fillable_in_admin' => false,
            /**
             * Per-form ACL (fill audience, submission viewers, delete policy).
             *
             * @see FormAccessControl
             */
            'access' => FormAccessControl::defaults(),
            /**
             * Schedule, capacity, and one-submission-per-person (Share & Access).
             *
             * @see FormAvailability
             */
            'availability' => FormAvailability::defaults(),
            /**
             * Origins allowed to iframe /forms/{slug}/embed (and /view).
             * Empty = same-origin framing only (CSP frame-ancestors 'self').
             * Entries must be absolute http(s) origins (scheme + host [+ port]).
             * Wildcards are rejected. Cross-origin JS widgets / CORS are out of scope.
             *
             * @var list<string>
             */
            'allowed_embed_origins' => [],
            /**
             * Optional email notifications after a successful submit.
             * { enabled, to: string|list, subject?, reply_to? }
             */
            'notifications' => [
                'enabled' => false,
                'to' => [],
                'subject' => null,
                'reply_to' => null,
            ],
            /**
             * Auto-reply to submitter (email field + optional double-opt-in note).
             *
             * @see AutoReplyDispatcher
             */
            'auto_reply' => [
                'enabled' => false,
                'email_field' => 'email',
                'subject' => null,
                'body' => null,
                'double_opt_in' => false,
            ],
            /**
             * Outbound webhook on successful submit (standalone — no Voodflow).
             *
             * @see FormWebhookDispatcher
             */
            'webhook' => [
                'enabled' => false,
                'url' => '',
                'secret' => '',
                'timeout' => 10,
            ],
            /**
             * Captcha widget (secrets in config/vforms.php, not schema).
             *
             * @see CaptchaVerifier
             */
            'captcha' => [
                'enabled' => false,
                'driver' => 'none',
            ],
            /**
             * Prefill from query string, logged-in user, or signed token.
             *
             * @see FormPrefill
             */
            'prefill' => [
                'enabled' => false,
                'from_query' => true,
                'from_auth' => true,
                'from_token' => true,
                'query_map' => [],
                'auth_map' => [],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function field(string $name = 'field', string $type = 'text'): array
    {
        $base = [
            'name' => $name,
            'type' => $type,
            'label' => ucfirst(str_replace('_', ' ', $name)),
            'placeholder' => '',
            /** Caption under the control (didactic / helper text). */
            'help' => '',
            /**
             * Grid width (Tailwind 6-col on md+):
             * full | half | third | two_thirds — default full (checkbox included).
             */
            'width' => 'full',
            /** Matches schema.steps[].id when navigation is steps/tabs. */
            'step' => null,
            'required' => false,
            /**
             * Optional convenience flags (merged into validation[] on save).
             * unique — no other passed submission may reuse this field value.
             * min_length / max_length — character bounds for text-like fields.
             */
            'unique' => false,
            'min_length' => null,
            'max_length' => null,
            'default' => null,
            /** Safe HTML body for type=html (Design tab). Falls back to default/help when empty. */
            'content' => null,
            /** static options when no data_source (select / radio) */
            'options' => [],
            /**
             * DataSource slug or uuid.
             * Modes:
             *   options — load list for select
             *   lookup  — resolve single record from typed value (email / id / code)
             *   search  — typeahead query against the source
             */
            'data_source' => null,
            'data_source_mode' => null,
            /** map API response paths into resolved[field].meta */
            'meta_paths' => [],
            /**
             * After select/lookup, copy resolved meta into other fields.
             * Map: target_field_name => meta_key (from data source meta_paths).
             * If empty, fields whose name matches a meta key are filled automatically.
             */
            'fill_map' => [],
            /**
             * Field names to wipe when this field’s value changes (verify input)
             * or after a successful verify. Use for later-step tags (labs) that
             * must not carry over when the identity field is re-verified.
             *
             * @var list<string>
             */
            'clear_fields' => [],
            'value_path' => 'value',
            'label_path' => 'label',
            'validation' => [],
            /**
             * Conditional visibility (server + client). Never trusted from client alone.
             * { mode: always|when|unless, logic: and|or, rules: [{ field, operator, value }] }
             * `field` may be a payload key, a dotted path (`resolved.x.meta.y`), or `{{token}}`.
             */
            'visibility' => [
                'mode' => 'always',
                'logic' => 'and',
                'rules' => [],
            ],
            'attrs' => [],
            /**
             * Optional UI hint for the public renderer (e.g. info = read-only box).
             */
            'ui' => null,
            /**
             * After lookup/verify (and on clear), resolve this {{token}} template into
             * the field value. Empty tokens → field cleared. Wins over fill_map for
             * the same target when both are set.
             */
            'display_template' => null,
            /**
             * comparison_list (display-only): iterate resolved[source_field].items
             * and compare compare_left vs item.meta[compare_meta] with operator.
             * display=table (default) shows Item | Meta | Result columns.
             * Labels/templates are free-form — set them per form in the builder.
             */
            'source_field' => null,
            'compare_left' => '',
            'compare_meta' => '',
            'operator' => 'gte',
            'display' => 'table',
            'column_item' => 'Item',
            'column_meta' => 'Meta',
            'column_result' => 'Result',
            /** @var list<array{label?: string, value?: string, value_pass?: string, value_fail?: string, value_bypass?: string, value_rules?: list<array<string, mixed>>}> */
            'extra_columns' => [],
            'result_pass' => 'OK',
            'result_fail' => 'Fail',
            'result_bypass' => 'Override',
            'row_pass' => '{{item.label}} — OK',
            'row_fail' => '{{item.label}} — Fail',
            'row_bypass' => '{{item.label}} — Override',
            'empty_text' => 'Select at least one item to see results.',
            /**
             * repeater: inline sub-fields repeated as rows.
             *
             * @var list<array<string, mixed>>
             */
            'subfields' => [],
            'min_rows' => 0,
            'max_rows' => 20,
            'add_label' => 'Add row',
            'item_label' => 'Row',
            /**
             * calculated: formula with {{fields.x}} tokens and sum/age/min/max().
             */
            'formula' => '',
        ];

        if ($type === 'repeater') {
            $base['min_rows'] = 1;
            $base['subfields'] = [
                self::field('item', 'text'),
            ];
        }

        // Verify button: required for type=verify; optional on tags (set verify_label to show).
        if ($type === 'verify' || $type === 'tags') {
            $base['verify_label'] = $type === 'verify' ? 'Check' : '';
            $base['verify_run_checks'] = true;
            $base['verify_success_message'] = 'Verified.';
            $base['verify_error_message'] = 'Could not verify this value.';
        }

        return $base;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rule(string $id = 'rule'): array
    {
        return FormRuleAst::emptyRule($id);
    }

    /**
     * @deprecated Use rule() — legacy pass-when check shape
     *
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
            'rules' => [],
            'on_fail' => 'block',
            'message' => 'Condition not met.',
        ];
    }
}
