<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms;

use Illuminate\Support\Facades\Route;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Voodflow\VoodbuilderForms\Http\Controllers\FormRuntimeController;
use Voodflow\VoodbuilderForms\Http\Middleware\SetFormsRuntimeMode;
use Voodflow\VoodbuilderForms\Support\CheckEngine;
use Voodflow\VoodbuilderForms\Support\DataSources\DataSourceManager;
use Voodflow\VoodbuilderForms\Support\FormSubmissionService;
use Voodflow\VoodbuilderForms\Support\VoodflowIntegration;

class VoodbuilderFormsServiceProvider extends PackageServiceProvider
{
    public static string $name = 'voodbuilder-forms';

    public static string $viewNamespace = 'voodbuilder-forms';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasTranslations()
            ->hasViews(static::$viewNamespace)
            ->hasMigrations([
                '2026_08_01_100000_create_voodbuilder_forms_table',
                '2026_08_01_100100_create_voodbuilder_form_data_sources_table',
                '2026_08_01_100200_create_voodbuilder_form_submissions_table',
            ]);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(DataSourceManager::class);
        $this->app->singleton(CheckEngine::class);
        $this->app->singleton(FormSubmissionService::class);

        // Register the lang namespace during register(), not only in boot.
        // Filament plugin activate() / FormsModule::registerBlocks() may call
        // __("voodbuilder-forms::…") before Spatie's bootPackageTranslations().
        // Laravel caches empty namespace loads forever for the request.
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'voodbuilder-forms');

        // Optional Voodflow bridge — never hard-requires the package.
        if (VoodflowIntegration::available()) {
            $this->app->register(FormsVoodflowServiceProvider::class);
        }

        $this->app->booting(function (): void {
            if (! (bool) config('voodbuilder-forms.auto_register_module', false)) {
                return;
            }

            VoodbuilderForms::activate();
        });
    }

    public function packageBooted(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'voodbuilder');
        $this->registerPublicRuntimeRoutes();
        $this->registerPublicRuntimeScript();

        // Editor blocks API is not a Filament page — ensure Forms tiles exist
        // even when the panel plugin has not run yet this request.
        $this->app->booted(function (): void {
            if (! (bool) config('voodbuilder-forms.enabled', true)) {
                return;
            }

            if (! class_exists(\Voodflow\Voodbuilder\Voodbuilder::class)) {
                return;
            }

            VoodbuilderForms::ensureModuleRegistered();

            if (VoodbuilderForms::moduleShouldBeEnabled()) {
                \Voodflow\VoodbuilderForms\Support\Editor\FormsEditorBlocks::register();
            }
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../resources/js/runtime/form-runtime.js' => public_path('vendor/voodbuilder-forms/form-runtime.js'),
                __DIR__.'/../resources/js/editor/plugin.js' => public_path('vendor/voodbuilder-forms/editor-plugin.js'),
            ], 'voodbuilder-forms-assets');
        }
    }

    /**
     * Inject form-runtime.js on VoodBuilder public layouts when a managed form
     * is present. Scripts cannot live inside saved page HTML (sanitizer strips them).
     */
    private function registerPublicRuntimeScript(): void
    {
        if (! (bool) config('voodbuilder-forms.enabled', true)) {
            return;
        }

        \Illuminate\Support\Facades\View::composer(
            [
                'voodbuilder::pages.site-page',
                'voodbuilder::layouts.app',
                'voodbuilder::layouts.chrome-app',
            ],
            function ($view): void {
                static $pushed = false;
                if ($pushed) {
                    return;
                }

                $html = '';
                $data = $view->getData();
                $page = $data['page'] ?? null;
                if (is_object($page) && method_exists($page, 'toArray')) {
                    $html = (string) ($page->html ?? $page->content ?? '');
                }
                if ($html === '' && isset($data['content'])) {
                    $html = (string) $data['content'];
                }

                // Always load on site pages when Forms is enabled — cheap and avoids
                // missing markers after sanitizer/attribute rewrites.
                if ($view->name() === 'voodbuilder::pages.site-page'
                    || str_contains($html, 'data-voodbuilder-managed-form')
                    || str_contains($html, 'data-voodbuilder-form-mount')
                ) {
                    $pushed = true;
                    $src = asset('vendor/voodbuilder-forms/form-runtime.js');
                    \Illuminate\Support\Facades\View::startPush('scripts');
                    echo '<script src="'.e($src).'" defer data-vb-forms-runtime></script>';
                    \Illuminate\Support\Facades\View::stopPush();
                }
            },
        );
    }

    /**
     * Public routes always registered (standalone + with VoodBuilder).
     * Module adds voodbuilder/* aliases when activated.
     */
    private function registerPublicRuntimeRoutes(): void
    {
        if (! (bool) config('voodbuilder-forms.enabled', true)) {
            return;
        }

        $prefix = trim((string) config('voodbuilder-forms.runtime.route_prefix', 'forms'), '/');

        Route::middleware(['web', 'throttle:'.config('voodbuilder-forms.runtime.throttle', '30,1'), SetFormsRuntimeMode::class.':public'])
            ->prefix($prefix)
            ->name('voodbuilder-forms.')
            ->group(function (): void {
                Route::get('{form}', [FormRuntimeController::class, 'schema'])->name('schema');
                Route::post('{form}/submit', [FormRuntimeController::class, 'submit'])->name('submit');
                Route::post('{form}/lookup', [FormRuntimeController::class, 'lookup'])
                    ->middleware('throttle:'.config('voodbuilder-forms.runtime.lookup_throttle', '60,1'))
                    ->name('lookup');
                Route::post('{form}/check', [FormRuntimeController::class, 'check'])->name('check');
                Route::post('{form}/action', [FormRuntimeController::class, 'action'])->name('action');
            });

        $adminPrefix = trim((string) config('voodbuilder-forms.runtime.admin_route_prefix', 'forms-admin'), '/');

        Route::middleware([
            'web',
            'auth',
            'throttle:'.config('voodbuilder-forms.runtime.admin_throttle', '60,1'),
            SetFormsRuntimeMode::class.':admin',
        ])
            ->prefix($adminPrefix)
            ->name('voodbuilder-forms.admin.')
            ->group(function (): void {
                Route::get('{form}', [FormRuntimeController::class, 'schema'])->name('schema');
                Route::post('{form}/submit', [FormRuntimeController::class, 'submit'])->name('submit');
                Route::post('{form}/lookup', [FormRuntimeController::class, 'lookup'])
                    ->middleware('throttle:'.config('voodbuilder-forms.runtime.lookup_throttle', '60,1'))
                    ->name('lookup');
                Route::post('{form}/check', [FormRuntimeController::class, 'check'])->name('check');
                Route::post('{form}/action', [FormRuntimeController::class, 'action'])->name('action');
            });
    }
}
