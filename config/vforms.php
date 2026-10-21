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
    | Admin authorization
    |--------------------------------------------------------------------------
    |
    | How Filament resource policies resolve ViewAny / Create / … abilities:
    |
    | - auto (default): named abilities when Filament Shield is installed;
    |   otherwise any Filament panel user sees Forms.
    | - permissions: always require named abilities (Shield / custom Gate).
    | - panel: always allow Filament panel users (ignore named abilities).
    |
    */
    'authorization' => [
        'driver' => env('VFORMS_AUTHORIZATION', 'auto'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Auto-register FormsModule without Filament plugin
    |--------------------------------------------------------------------------
    |
    | When false (default), the module activates only after
    | VformsPlugin is registered on a Filament panel.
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
        'directory' => env('FORMS_UPLOAD_DIR', 'vforms/uploads'),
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
    | Outbound webhooks (native, no Voodflow)
    |--------------------------------------------------------------------------
    */
    'webhooks' => [
        'enabled' => (bool) env('FORMS_WEBHOOKS_ENABLED', true),
        'timeout' => (int) env('FORMS_WEBHOOK_TIMEOUT', 10),
        'connect_timeout' => (int) env('FORMS_WEBHOOK_CONNECT_TIMEOUT', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Captcha drivers (site/secret keys — never store secrets in form schema)
    |--------------------------------------------------------------------------
    */
    'captcha' => [
        'enabled' => (bool) env('FORMS_CAPTCHA_ENABLED', true),
        'drivers' => [
            'turnstile' => [
                'site_key' => env('FORMS_TURNSTILE_SITE_KEY', ''),
                'secret_key' => env('FORMS_TURNSTILE_SECRET_KEY', ''),
            ],
            'recaptcha_v2' => [
                'site_key' => env('FORMS_RECAPTCHA_V2_SITE_KEY', ''),
                'secret_key' => env('FORMS_RECAPTCHA_V2_SECRET_KEY', ''),
            ],
            'recaptcha_v3' => [
                'site_key' => env('FORMS_RECAPTCHA_V3_SITE_KEY', ''),
                'secret_key' => env('FORMS_RECAPTCHA_V3_SECRET_KEY', ''),
                'min_score' => (float) env('FORMS_RECAPTCHA_V3_MIN_SCORE', 0.5),
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Prefill tokens
    |--------------------------------------------------------------------------
    */
    'prefill' => [
        'token_ttl' => (int) env('FORMS_PREFILL_TOKEN_TTL', 86400),
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics (form_events table)
    |--------------------------------------------------------------------------
    */
    'analytics' => [
        'enabled' => (bool) env('FORMS_ANALYTICS_ENABLED', true),
        // Deduplicate view/start for the same browser session (remounts / double script).
        'session_dedupe_hours' => (int) env('FORMS_ANALYTICS_SESSION_DEDUPE_HOURS', 12),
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
    | Data source lookup / typeahead
    |--------------------------------------------------------------------------
    |
    | Typeahead never loads the full catalog into the browser: the client sends
    | a query string and the server returns at most max_limit rows. Prefer remote
    | filtering (HTTP query_param / Eloquent LIKE). HTTP local_filter is a
    | bounded safety net for APIs that ignore the search param.
    |
    */
    'data_sources' => [
        'min_query_length' => (int) env('FORMS_LOOKUP_MIN_QUERY', 2),
        'max_limit' => (int) env('FORMS_LOOKUP_MAX_LIMIT', 25),
        'debounce_ms' => (int) env('FORMS_LOOKUP_DEBOUNCE_MS', 280),
    ],

    /*
    |--------------------------------------------------------------------------
    | Model integrations (owned by Vforms)
    |--------------------------------------------------------------------------
    |
    | Discover Eloquent models for the Model Integration admin UI. Data sources
    | with driver "eloquent" select one of these integrations — no dependency
    | on voodflow/voodbuilder.
    |
    */
    'model_integrations' => [
        'discover_paths' => [
            // Resolved at runtime via app_path('Models') in config merge if needed;
            // host apps may override with absolute paths.
        ],
        'excluded_models' => [
            // \App\Models\SomeInternalModel::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Legacy Eloquent FQCN allow-list
    |--------------------------------------------------------------------------
    |
    | Preferred path: Form data sources with driver "eloquent" select a
    | Vforms Model Integration (config.model_integration_id). The
    | integration's essential fields define label / search / meta.
    |
    | This allow-list only applies to the deprecated legacy config shape
    | (config.model = FQCN). Empty = deny all legacy FQCN sources.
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
