<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Modules\Forms;

use Illuminate\Routing\Router;
use Voodflow\Voodbuilder\Contracts\RegistersRoutes;
use Voodflow\Voodbuilder\Modules\AbstractVoodBuilderModule;
use Voodflow\Voodbuilder\Modules\ModuleContext;
use Voodflow\Voodbuilder\Modules\ModuleRegistry;

/**
 * Forms admin, editor APIs, and runtime endpoints.
 *
 * Will absorb form submit routes and GrapesJS forms UI currently under PagesModule (GrapesJsFormController, grapesjs-plugin-forms). Form submission events remain host-extensible.
 */
final class FormsModule extends AbstractVoodBuilderModule implements RegistersRoutes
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
        // Routes will move here from voodbuilder core during extraction. Example placeholders:
        //
        // Route::middleware(['web', 'auth', 'throttle:60,1'])
        //     ->prefix('voodbuilder/grapesjs')
        //     ->name('voodbuilder.grapesjs.')
        //     ->group(function (): void {
        //         // ...
        //     });
    }

    public function register(ModuleContext $context): void
    {
        $this->registerRoutes($context->app->make(Router::class), $context);
    }

    public static function isEnabled(): bool
    {
        $registry = app(ModuleRegistry::class);

        return $registry->has(self::ID) && $registry->isEnabled(self::ID);
    }
}
