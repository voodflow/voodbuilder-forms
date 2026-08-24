<?php

declare(strict_types=1);

namespace Voodflow\Vforms;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Livewire\Livewire;
use Voodflow\Vforms\Http\Controllers\FormPublicPageController;
use Voodflow\Vforms\Http\Controllers\FormRuntimeController;
use Voodflow\Vforms\Http\Middleware\SetFormsRuntimeMode;
use Voodflow\Vforms\Livewire\PublicForm;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Policies\FormPolicy;
use Voodflow\Vforms\Policies\FormSubmissionPolicy;
use Voodflow\Vforms\Support\AnalyticsTracker;
use Voodflow\Vforms\Support\CheckEngine;
use Voodflow\Vforms\Support\DataSources\DataSourceManager;
use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;
use Voodflow\Vforms\Support\FormSubmissionService;
use Voodflow\Vforms\Support\FormUploadService;
use Voodflow\Vforms\Support\NotificationDispatcher;
use Voodflow\Vforms\Support\VisibilityEngine;
use Voodflow\Vforms\Support\VoodbuilderIntegration;
use Voodflow\Vforms\Support\VoodflowIntegration;

class VformsServiceProvider extends PackageServiceProvider
{
    public static string $name = 'vforms';

    public static string $viewNamespace = 'vforms';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasTranslations()
            ->hasViews(static::$viewNamespace)
            ->hasMigrations([
                '2026_08_01_100000_create_vforms_table',
                '2026_08_01_100100_create_vforms_data_sources_table',
                '2026_08_01_100200_create_vforms_submissions_table',
                '2026_08_02_100000_add_submission_number_and_vforms_events',
                '2026_08_03_100000_create_vforms_model_integrations_table',
                '2026_08_03_145446_add_source_and_embed_tokens_to_vforms',
                '2026_08_03_180000_add_user_id_and_soft_deletes_to_vforms',
                '2026_08_06_120000_add_uses_count_to_vforms_embed_tokens',
                '2026_08_06_160000_add_locale_and_translation_group_to_vforms',
            ])
            ->runsMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(DataSourceManager::class);
        $this->app->singleton(CheckEngine::class);
        $this->app->singleton(VisibilityEngine::class);
        $this->app->singleton(FieldTypeRegistry::class);
        $this->app->singleton(FormUploadService::class);
        $this->app->singleton(NotificationDispatcher::class);
        $this->app->singleton(AnalyticsTracker::class);
        $this->app->singleton(FormSubmissionService::class);

        // Register the lang namespace during register(), not only in boot.
        // Filament plugin activate() / FormsModule::registerBlocks() may call
        // __("vforms::…") before Spatie's bootPackageTranslations().
        // Laravel caches empty namespace loads forever for the request.
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'vforms');

        // Optional Voodflow bridge — never hard-requires the package.
        if (VoodflowIntegration::available()) {
            $this->app->register(FormsVoodflowServiceProvider::class);
        }

        $this->app->booting(function (): void {
            if (! (bool) config('vforms.auto_register_module', false)) {
                return;
            }

            Vforms::activate();
        });
    }

    public function packageBooted(): void
    {
        Gate::policy(Form::class, FormPolicy::class);
        Gate::policy(FormSubmission::class, FormSubmissionPolicy::class);

        $this->registerPublicRuntimeRoutes();
        $this->registerPublicRuntimeScript();
        $this->registerVoodbuilderThemeBridge();
        $this->registerFilamentRuntimeScript();
        $this->registerLivewire();

        // Editor blocks only when VoodBuilder companion is present and enabled.
        $this->app->booted(function (): void {
            if (! (bool) config('vforms.enabled', true)) {
                return;
            }

            if (! VoodbuilderIntegration::enabled()) {
                return;
            }

            Vforms::ensureModuleRegistered();

            if (Vforms::moduleShouldBeEnabled()) {
                \Voodflow\Vforms\Support\Editor\FormsEditorBlocks::register();
            }

            \Voodflow\Vforms\Support\VoodbuilderThemeBridge::ensurePublishedAssets();
            $this->registerVoodbuilderCanvasStyles();
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../resources/js/runtime/form-runtime.js' => public_path('vendor/vforms/form-runtime.js'),
                __DIR__.'/../resources/js/editor/plugin.js' => public_path('vendor/vforms/editor-plugin.js'),
                __DIR__.'/../resources/css/voodbuilder-bridge.css' => public_path('vendor/vforms/voodbuilder-bridge.css'),
                __DIR__.'/../resources/css/form-steps.css' => public_path('vendor/vforms/form-steps.css'),
                __DIR__.'/../resources/dist/checks-flow.js' => public_path('vendor/vforms/checks-flow.js'),
                __DIR__.'/../resources/dist/checks-flow.css' => public_path('vendor/vforms/checks-flow.css'),
            ], 'vforms-assets');
        }
    }

    private function registerLivewire(): void
    {
        if (! class_exists(Livewire::class)) {
            return;
        }

        Livewire::component('vforms.public-form', PublicForm::class);
    }

    /**
     * Load form-runtime.js on Filament Create/Edit/Fill form pages (Builder preview + Fill).
     * Nested @push from Placeholder HtmlString is unreliable; a panel hook is stable.
     */
    private function registerFilamentRuntimeScript(): void
    {
        if (! (bool) config('vforms.enabled', true)) {
            return;
        }

        if (! class_exists(\Filament\Support\Facades\FilamentView::class)
            || ! class_exists(\Filament\View\PanelsRenderHook::class)) {
            return;
        }

        \Filament\Support\Facades\FilamentView::registerRenderHook(
            \Filament\View\PanelsRenderHook::SCRIPTS_AFTER,
            function (): string {
                $src = e(asset('vendor/vforms/form-runtime.js'));

                return '<script src="'.$src.'" defer data-vforms-runtime></script>';
            },
            scopes: [
                \Voodflow\Vforms\Filament\Resources\FormResource\Pages\CreateForm::class,
                \Voodflow\Vforms\Filament\Resources\FormResource\Pages\EditForm::class,
                \Voodflow\Vforms\Filament\Resources\FormResource\Pages\FillForm::class,
            ],
        );

        \Filament\Support\Facades\FilamentView::registerRenderHook(
            \Filament\View\PanelsRenderHook::SCRIPTS_AFTER,
            function (): string {
                $publicJs = public_path('vendor/vforms/checks-flow.js');
                $packageJs = __DIR__.'/../resources/dist/checks-flow.js';
                $packageCss = __DIR__.'/../resources/dist/checks-flow.css';
                $publicCss = public_path('vendor/vforms/checks-flow.css');

                if (! is_file($publicJs) && is_file($packageJs)) {
                    @mkdir(dirname($publicJs), 0775, true);
                    @copy($packageJs, $publicJs);
                    if (is_file($packageCss)) {
                        @copy($packageCss, $publicCss);
                    }
                }

                $srcPath = is_file($publicJs) ? $publicJs : $packageJs;
                if (! is_file($srcPath)) {
                    return '';
                }

                $tags = '';
                $cssPath = is_file($publicCss) ? $publicCss : $packageCss;
                if (is_file($cssPath) && is_file($publicCss)) {
                    $tags .= '<link rel="stylesheet" href="'.e(asset('vendor/vforms/checks-flow.css')).'" data-vforms-checks-flow-css />';
                }
                $tags .= '<script src="'.e(asset('vendor/vforms/checks-flow.js')).'?v='.e((string) filemtime($srcPath)).'" defer data-vforms-checks-flow></script>';

                return $tags;
            },
            scopes: [
                \Voodflow\Vforms\Filament\Resources\FormResource\Pages\CreateForm::class,
                \Voodflow\Vforms\Filament\Resources\FormResource\Pages\EditForm::class,
            ],
        );

        \Filament\Support\Facades\FilamentView::registerRenderHook(
            \Filament\View\PanelsRenderHook::HEAD_END,
            fn (): string => view('vforms::filament.admin-tweaks')->render(),
            scopes: [
                \Voodflow\Vforms\Filament\Resources\FormResource\Pages\CreateForm::class,
                \Voodflow\Vforms\Filament\Resources\FormResource\Pages\EditForm::class,
            ],
        );
    }

    /**
     * Inject form-runtime.js on VoodBuilder public layouts when that companion
     * is present. Standalone hosts should include the published asset manually
     * or use the Livewire PublicForm component (it loads the script).
     */
    private function registerPublicRuntimeScript(): void
    {
        if (! (bool) config('vforms.enabled', true)) {
            return;
        }

        if (! VoodbuilderIntegration::available()) {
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

                // Always load on VoodBuilder public layouts when Forms is enabled.
                // Do not inspect $page->content — it is often a JSON array (RichEditor)
                // and casting it to string causes "Array to string conversion".
                $pushed = true;
                $src = asset('vendor/vforms/form-runtime.js');
                \Illuminate\Support\Facades\View::startPush('scripts');
                echo '<script src="'.e($src).'" defer data-vforms-runtime></script>';
                \Illuminate\Support\Facades\View::stopPush();
            },
        );
    }

    /**
     * Inject owned form chrome + theme bridge into VoodBuilder public &lt;head&gt;.
     * voodbuilder must not import .vforms-* CSS itself.
     */
    private function registerVoodbuilderThemeBridge(): void
    {
        if (! (bool) config('vforms.enabled', true)) {
            return;
        }

        if (! VoodbuilderIntegration::available()) {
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

                // Skip the editor host shell — canvas loads CSS via canvasStyles.
                if (($view->getData()['editorEditor'] ?? false) === true) {
                    return;
                }

                $pushed = true;
                \Illuminate\Support\Facades\View::startPush('head');
                echo \Voodflow\Vforms\Support\VoodbuilderThemeBridge::headTags();
                \Illuminate\Support\Facades\View::stopPush();
            },
        );
    }

    /**
     * Append root-relative form CSS URLs to Grapes canvasStyles when VoodBuilder
     * is present — without requiring voodbuilder's Vite theme to @import them.
     */
    private function registerVoodbuilderCanvasStyles(): void
    {
        if (! class_exists(\Voodflow\Voodbuilder\Support\VoodbuilderPaths::class)) {
            return;
        }

        $defaults = \Voodflow\Voodbuilder\Support\VoodbuilderPaths::editorCanvasStyleEntries();
        $current = config('voodbuilder.editor.canvas_styles');
        $base = is_array($current) && $current !== [] ? $current : $defaults;
        $extra = \Voodflow\Vforms\Support\VoodbuilderThemeBridge::canvasStyleUrls();

        config([
            'voodbuilder.editor.canvas_styles' => array_values(array_unique([
                ...$base,
                ...$extra,
            ])),
        ]);
    }

    /**
     * Public routes always registered (standalone + with VoodBuilder).
     * Module adds voodbuilder/* aliases when activated.
     */
    private function registerPublicRuntimeRoutes(): void
    {
        if (! (bool) config('vforms.enabled', true)) {
            return;
        }

        $prefix = trim((string) config('vforms.runtime.route_prefix', 'forms'), '/');

        Route::middleware(['web', 'throttle:'.config('vforms.runtime.throttle', '30,1'), SetFormsRuntimeMode::class.':public'])
            ->prefix($prefix)
            ->name('vforms.')
            ->group(function (): void {
                // HTML pages before JSON schema catch-all.
                Route::get('{form}/view', [FormPublicPageController::class, 'view'])->name('view');
                Route::get('{form}/embed', [FormPublicPageController::class, 'embed'])->name('embed');

                Route::get('{form}', [FormRuntimeController::class, 'schema'])->name('schema');
                Route::post('{form}/submit', [FormRuntimeController::class, 'submit'])->name('submit');
                Route::post('{form}/track', [FormRuntimeController::class, 'track'])
                    ->middleware('throttle:'.config('vforms.runtime.lookup_throttle', '60,1'))
                    ->name('track');
                Route::post('{form}/lookup', [FormRuntimeController::class, 'lookup'])
                    ->middleware('throttle:'.config('vforms.runtime.lookup_throttle', '60,1'))
                    ->name('lookup');
                Route::post('{form}/check', [FormRuntimeController::class, 'check'])->name('check');
                Route::post('{form}/action', [FormRuntimeController::class, 'action'])->name('action');
                Route::post('{form}/upload', [FormRuntimeController::class, 'upload'])
                    ->middleware('throttle:'.config('vforms.runtime.upload_throttle', '20,1'))
                    ->name('upload');
                Route::post('{form}/verify', [FormRuntimeController::class, 'verify'])
                    ->middleware('throttle:'.config('vforms.runtime.lookup_throttle', '60,1'))
                    ->name('verify');
            });

        $adminPrefix = trim((string) config('vforms.runtime.admin_route_prefix', 'forms-admin'), '/');

        Route::middleware([
            'web',
            'auth',
            'throttle:'.config('vforms.runtime.admin_throttle', '60,1'),
            SetFormsRuntimeMode::class.':admin',
        ])
            ->prefix($adminPrefix)
            ->name('vforms.admin.')
            ->group(function (): void {
                Route::get('{form}', [FormRuntimeController::class, 'schema'])->name('schema');
                Route::post('{form}/submit', [FormRuntimeController::class, 'submit'])->name('submit');
                Route::post('{form}/track', [FormRuntimeController::class, 'track'])
                    ->middleware('throttle:'.config('vforms.runtime.lookup_throttle', '60,1'))
                    ->name('track');
                Route::post('{form}/lookup', [FormRuntimeController::class, 'lookup'])
                    ->middleware('throttle:'.config('vforms.runtime.lookup_throttle', '60,1'))
                    ->name('lookup');
                Route::post('{form}/check', [FormRuntimeController::class, 'check'])->name('check');
                Route::post('{form}/action', [FormRuntimeController::class, 'action'])->name('action');
                Route::post('{form}/upload', [FormRuntimeController::class, 'upload'])
                    ->middleware('throttle:'.config('vforms.runtime.upload_throttle', '20,1'))
                    ->name('upload');
                Route::post('{form}/verify', [FormRuntimeController::class, 'verify'])
                    ->middleware('throttle:'.config('vforms.runtime.lookup_throttle', '60,1'))
                    ->name('verify');
            });
    }
}
