<?php

declare(strict_types=1);

return [
    'navigation' => [
        'group' => 'Forms',
        'label' => 'Forms',
        'data_sources' => 'Form data sources',
        'model_integrations' => 'Model integrations',
        'submissions' => 'Form submissions',
        'fill' => 'Fill forms',
    ],

    'model' => [
        'label' => 'Form',
        'plural' => 'Forms',
        'data_source' => 'Data source',
        'data_sources' => 'Data sources',
        'model_integration' => 'Model integration',
        'model_integrations' => 'Model integrations',
        'submission' => 'Submission',
        'submissions' => 'Submissions',
    ],

    'data_sources' => [
        'model_integration' => [
            'section' => 'Model integration',
            'description' => 'Pick a Model Integration from Forms. Value, label, search and meta columns are taken from its essential fields.',
            'field' => 'Model integration',
            'helper' => 'Configure models under Forms → Model integrations, then select one here.',
        ],
    ],

    'model_integrations' => [
        'sections' => [
            'details' => 'Integration details',
        ],
        'fields' => [
            'model_class' => 'Model class',
            'model_alias' => 'Payload alias',
            'essential_fields' => 'Essential fields',
            'relations' => 'Relations',
            'relation_name' => 'Relation',
            'relation_alias' => 'Alias',
            'relation_fields' => 'Relation fields',
            'nested_relations' => 'Nested relations',
            'expand_relation' => 'Nested relation',
            'fields_to_load' => 'Fields to load',
        ],
        'helpers' => [
            'model_alias' => 'Optional short key used when referencing this integration.',
            'nested_relations' => 'Eager-load nested relations and pick which fields to expose in meta.',
        ],
        'actions' => [
            'add_relation' => 'Add relation',
        ],
    ],

    'tabs' => [
        'general' => 'General',
        'fields' => 'Fields',
        'checks' => 'Checks / gates',
        'settings' => 'Settings',
    ],

    'fields' => [
        'name' => 'Name',
        'slug' => 'Slug',
        'description' => 'Description',
        'enabled' => 'Enabled',
        'workflow_id' => 'Workflow ID',
        'workflow_id_help' => 'Optional Voodflow workflow UUID. Prefer listening to FormSubmitted for multi-workflow setups.',
        'fields' => 'Fields',
        'checks' => 'Checks',
        'checks_help' => 'Use tokens like {{resolved.email.meta.access_level}} and {{resolved.lab_id.meta.access_level}} for mid-form gates.',
        'help' => 'Help / caption',
        'help_help' => 'Short didactic text under the field.',
        'width' => 'Width',
        'width_help' => 'Use half + half (or third + third + third) to place fields side by side.',
        'width_full' => 'Full row',
        'width_half' => 'Half (2 per row)',
        'width_third' => 'Third (3 per row)',
        'width_two_thirds' => 'Two thirds',
        'step' => 'Step / tab id',
        'step_help' => 'Must match a Step id when navigation is Steps or Tabs.',
        'steps' => 'Steps / tabs',
        'steps_help' => 'Optional. Used when Settings → Navigation is Steps or Tabs.',
        'navigation' => 'Navigation',
        'navigation_help' => 'Steps/Tabs use the Steps list on the Fields tab.',
        'layout_mode' => 'Layout mode',
        'layout_mode_help' => 'Composable canvas mode lands next: bind fields as editable page blocks.',
        'layout_schema' => 'Automatic (from admin schema)',
        'layout_canvas' => 'Composable (page editor) — coming next',
        'nav_none' => 'Single page',
        'nav_steps' => 'Steps (wizard)',
        'nav_tabs' => 'Tabs',
        'submit_label' => 'Submit button label',
        'intro_text' => 'Intro text',
        'intro_text_help' => 'Shown above the fields. For rich layout around the form, add Text/Heading blocks in the page editor beside this form section.',
        'outro_text' => 'Outro text',
        'available_in_editor' => 'Available in page editor / front',
        'available_in_editor_help' => 'Off = backend only: hidden from the page editor and blocked on the public form API.',
        'available_on_front' => 'Available on public front',
        'available_on_front_help' => 'Off = admin/backend only: blocked on the public form API.',
        'available_in_editor_short' => 'Editor',
        'fillable_in_admin' => 'Fillable in admin',
        'fillable_in_admin_help' => 'Staff can complete this form under Fill forms (same lookups and checks as the front).',
        'fillable_in_admin_short' => 'Admin fill',
        'actions' => 'Action buttons',
        'actions_help' => 'Mid-form buttons. Runs checks then fires FormActionTriggered for host listeners.',
        'actions_help_voodflow' => 'Mid-form buttons. Runs checks then fires FormActionTriggered for Voodflow / host listeners.',
        'action_dispatch' => 'Dispatch FormActionTriggered',
        'action_dispatch_help' => 'Lets host listeners react. Forms does not run workflow logic.',
        'action_dispatch_help_voodflow' => 'Lets Voodflow or host listeners react.',
        'dispatch_event' => 'Dispatch FormSubmitted event',
        'dispatch_event_voodflow' => 'Dispatch FormSubmitted (Voodflow / listeners)',
        'verify_label' => 'Verify button label',
        'verify_run_checks' => 'Run checks after verify',
        'visibility_mode' => 'Visibility',
        'visibility_rules' => 'Visibility rules (JSON)',
        'visibility_rules_help' => 'Optional JSON array: [{"field":"x","operator":"eq","value":"1"}]',
        'notifications_enabled' => 'Email notifications',
        'notifications_to' => 'Notify emails',
        'notifications_to_help' => 'Comma-separated recipients',
    ],

    'actions' => [
        'add_field' => 'Add field',
        'add_check' => 'Add check',
        'add_step' => 'Add step',
        'add_action' => 'Add action button',
    ],

    'fill' => [
        'title' => 'Fill forms',
        'hint' => 'Forms marked “Fillable in admin”. Same lookups, checks and events as the front.',
        'open' => 'Fill',
    ],

    'editor' => [
        'title' => 'Forms',
        'hint' => 'Drop a managed form block, then pick the form in admin.',
        'empty' => 'No forms yet — create one in Forms admin.',
        'placeholder' => 'Managed form',
        'block_label' => 'Managed form',
    ],

    'orphan' => [
        'title' => 'Data without Forms module',
        'body' => 'Found saved Forms data, but the module is disabled. Re-enable the module (or install vforms) to manage it again.',
    ],
];
