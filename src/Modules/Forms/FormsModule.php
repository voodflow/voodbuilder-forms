<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Modules\Forms;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Voodflow\Voodbuilder\Contracts\RegistersBlocks;
use Voodflow\Voodbuilder\Contracts\RegistersRoutes;
use Voodflow\Voodbuilder\Modules\AbstractVoodBuilderModule;
use Voodflow\Voodbuilder\Modules\ModuleContext;
use Voodflow\Voodbuilder\Modules\ModuleRegistry;
use Voodflow\Voodbuilder\Support\Editor\EditorBlockRegistry;
use Voodflow\VoodbuilderForms\Http\Controllers\FormRuntimeController;
use Voodflow\VoodbuilderForms\Http\Middleware\SetFormsRuntimeMode;
use Voodflow\VoodbuilderForms\Support\Editor\FormsEditorBlocks;

/**
 * Forms admin, editor blocks, and public runtime endpoints.
 *
 * Lives in the companion package under the VoodBuilder Modules namespace so the
 * ModuleRegistry treats it like other extracted modules — without Core knowing
 * about Forms ahead of time.
 */
final class FormsModule extends AbstractVoodBuilderModule implements RegistersRoutes, RegistersBlocks
{
    public const ID = 'forms';

    public function id(): string
    {
        return self::ID;
    }

    public function name(): string
    {
        return 'Forms';
    }

    public function capabilities(): array
    {
        return [
            'pages.forms',
        ];
    }

    public function registerRoutes(Router $router, ModuleContext $context): void
    {
        // Public runtime is also registered by VoodbuilderFormsServiceProvider
        // so Forms works in standalone mode without this module. When the
        // module is active we keep editor-oriented aliases under voodbuilder/*.
        $prefix = trim((string) config('voodbuilder-forms.runtime.route_prefix', 'forms'), '/');

        Route::middleware(['web', 'throttle:'.config('voodbuilder-forms.runtime.throttle', '30,1'), SetFormsRuntimeMode::class.':public'])
            ->prefix('voodbuilder/'.$prefix)
            ->name('voodbuilder.forms.')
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

    public function registerBlocks(EditorBlockRegistry $blocks, ModuleContext $context): void
    {
        FormsEditorBlocks::register();
    }

    public function register(ModuleContext $context): void
    {
        $this->registerRoutes($context->app->make(Router::class), $context);
        $this->registerBlocks($context->app->make(EditorBlockRegistry::class), $context);
    }

    public static function isEnabled(): bool
    {
        $registry = app(ModuleRegistry::class);

        return $registry->has(self::ID) && $registry->isEnabled(self::ID);
    }
}
