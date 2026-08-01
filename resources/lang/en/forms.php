<?php

declare(strict_types=1);

return [
    'navigation' => [
        'group' => 'VoodBuilder',
        'label' => 'Forms',
        'data_sources' => 'Form data sources',
        'submissions' => 'Form submissions',
    ],

    'model' => [
        'label' => 'Form',
        'plural' => 'Forms',
        'data_source' => 'Data source',
        'data_sources' => 'Data sources',
        'submission' => 'Submission',
        'submissions' => 'Submissions',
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
    ],

    'actions' => [
        'add_field' => 'Add field',
        'add_check' => 'Add check',
        'add_step' => 'Add step',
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
        'body' => 'Found saved Forms data, but the module is disabled. Re-enable the module (or install voodbuilder-forms) to manage it again.',
    ],
];
