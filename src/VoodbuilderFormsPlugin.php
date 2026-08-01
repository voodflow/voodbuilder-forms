<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Voodflow\VoodbuilderForms\Filament\Resources\FormDataSourceResource;
use Voodflow\VoodbuilderForms\Filament\Resources\FormResource;
use Voodflow\VoodbuilderForms\Filament\Resources\FormSubmissionResource;

/**
 * FilamentPHP 5 plugin that extends VoodBuilder with Forms (optional).
 *
 * Registering this plugin on a panel activates FormsModule (when VoodBuilder is
 * present) and Filament resources. Omitting it disables admin UI even if the
 * Composer package remains installed.
 */
class VoodbuilderFormsPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }

    public function getId(): string
    {
        return 'voodbuilder-forms';
    }

    public function register(Panel $panel): void
    {
        VoodbuilderForms::activate();

        if (! VoodbuilderForms::moduleShouldBeEnabled()) {
            return;
        }

        $panel->resources([
            FormResource::class,
            FormDataSourceResource::class,
            FormSubmissionResource::class,
        ])->pages([
            \Voodflow\VoodbuilderForms\Filament\Pages\FillForms::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
