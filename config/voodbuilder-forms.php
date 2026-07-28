<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Enable Forms plugin features
    |--------------------------------------------------------------------------
    |
    | Master switch for the package. Also gated by voodbuilder.modules.forms
    | and entitlements.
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
];
