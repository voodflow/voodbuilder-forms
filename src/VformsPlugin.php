<?php

declare(strict_types=1);

namespace Voodflow\Vforms;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Voodflow\Vforms\Filament\Pages\FillForms;
use Voodflow\Vforms\Filament\Resources\FormDataSourceResource;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Filament\Resources\FormSubmissionResource;
use Voodflow\Vforms\Filament\Resources\ModelIntegrationResource;

/**
 * FilamentPHP 5 plugin for Vforms admin UI.
 *
 * Registering this plugin on a panel activates Filament resources/pages and,
 * when VoodBuilder is present, optionally registers FormsModule + editor blocks.
 * Omitting it disables admin UI even if the Composer package remains installed.
 */
class VformsPlugin implements Plugin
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
        return 'vforms';
    }

    public function register(Panel $panel): void
    {
        Vforms::activate();

        if (! Vforms::moduleShouldBeEnabled()) {
            return;
        }

        $panel->resources([
            FormResource::class,
            FormDataSourceResource::class,
            ModelIntegrationResource::class,
            FormSubmissionResource::class,
        ])->pages([
            FillForms::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
