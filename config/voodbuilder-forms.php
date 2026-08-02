<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Enable Forms plugin features
    |--------------------------------------------------------------------------
    |
    | Master switch for the package. Soft-gated by VoodBuilder module flags
    | when that companion is present; Forms never hard-requires it.
    |
    */
    'enabled' => env('FORMS_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Auto-register FormsModule without Filament plugin
    |--------------------------------------------------------------------------
    |
    | When false (default), the module activates only after
    | VoodbuilderFormsPlugin is registered on a Filament panel.
    |
    | Enable for Testbench or rare headless installs that never use Filament.
    |
    */
    'auto_register_module' => env('FORMS_AUTO_REGISTER', false),

    /*
    |--------------------------------------------------------------------------
    | Standalone mode (no VoodBuilder)
    |--------------------------------------------------------------------------
    |
    | Forms CRUD + public runtime work without VoodBuilder. Editor blocks and
    | module registration are skipped when VoodBuilder classes are absent.
    | This flag forces standalone behaviour even if VoodBuilder is installed.
    |
    */
    'standalone' => env('FORMS_STANDALONE', false),

    /*
    |--------------------------------------------------------------------------
    | Voodflow integration
    |--------------------------------------------------------------------------
    |
    | When true and voodflow/voodflow is installed, Forms registers workflow
    | nodes + listens for FormSubmitted. Voodflow itself never imports Forms.
    |
    */
    'voodflow' => [
        'enabled' => env('FORMS_VOODFLOW_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Public + admin runtime
    |--------------------------------------------------------------------------
    */
    'runtime' => [
        'route_prefix' => env('FORMS_ROUTE_PREFIX', 'forms'),
        'admin_route_prefix' => env('FORMS_ADMIN_ROUTE_PREFIX', 'forms-admin'),
        'throttle' => env('FORMS_THROTTLE', '30,1'),
        'lookup_throttle' => env('FORMS_LOOKUP_THROTTLE', '60,1'),
        'upload_throttle' => env('FORMS_UPLOAD_THROTTLE', '20,1'),
        'admin_throttle' => env('FORMS_ADMIN_THROTTLE', '60,1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    */
    'security' => [
        'require_same_origin' => (bool) env('FORMS_REQUIRE_SAME_ORIGIN', true),
        'block_ssrf' => (bool) env('FORMS_BLOCK_SSRF', true),
        // When DNS cannot resolve a data-source host, fail closed unless true.
        'allow_unresolved_hosts' => (bool) env('FORMS_ALLOW_UNRESOLVED_HOSTS', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | File uploads (file / signature field types)
    |--------------------------------------------------------------------------
    */
    'uploads' => [
        'disk' => env('FORMS_UPLOAD_DISK', 'local'),
        'directory' => env('FORMS_UPLOAD_DIR', 'voodbuilder-forms/uploads'),
        'max_kb' => (int) env('FORMS_UPLOAD_MAX_KB', 5120),
        'mimes' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'csv'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications (mail after successful submit)
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'enabled' => (bool) env('FORMS_NOTIFICATIONS_ENABLED', true),
        'queue' => env('FORMS_NOTIFICATIONS_QUEUE', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics (form_events table)
    |--------------------------------------------------------------------------
    */
    'analytics' => [
        'enabled' => (bool) env('FORMS_ANALYTICS_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP data sources
    |--------------------------------------------------------------------------
    */
    'http' => [
        'timeout' => (int) env('FORMS_HTTP_TIMEOUT', 10),
        'connect_timeout' => (int) env('FORMS_HTTP_CONNECT_TIMEOUT', 5),
        // Absolute URLs only by default; set false only in trusted networks.
        'allow_relative_urls' => (bool) env('FORMS_HTTP_ALLOW_RELATIVE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Eloquent data sources allow-list
    |--------------------------------------------------------------------------
    |
    | Only these model FQCNs may be used by the "eloquent" driver. Empty =
    | deny all (safe default). Host apps must opt-in explicitly.
    |
    */
    'eloquent_allowlist' => [
        // \App\Models\User::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Named callback data sources
    |--------------------------------------------------------------------------
    |
    | Map slug => invokable class or callable. Forms never hardcodes host logic;
    | the host registers callbacks here or via DataSourceManager::registerCallback().
    |
    */
    'callbacks' => [
        // 'users-by-email' => \App\Forms\Lookups\UserByEmail::class,
    ],
];
