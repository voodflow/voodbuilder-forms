<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms;

use Voodflow\Voodbuilder\Modules\Forms\FormsModule;
use Voodflow\Voodbuilder\Support\GrapesJs\GrapesJsEditorGate;
use Voodflow\Voodbuilder\Voodbuilder;
use Voodflow\VoodbuilderForms\Support\VoodbuilderFormsEditorLabels;

/**
 * Runtime activation for the Filament plugin.
 *
 * Installing the Composer package alone is not enough: the host must register
 * VoodbuilderFormsPlugin on a Filament panel (unless auto_register_module is on).
 */
final class VoodbuilderForms
{
    private static bool $activated = false;

    private static bool $labelsRegistered = false;

    public static function reset(): void
    {
        self::$activated = false;
        self::$labelsRegistered = false;
    }

    public static function activate(): void
    {
        self::$activated = true;
        self::ensureModuleRegistered();
        self::ensureEditorLabelsRegistered();
    }

    public static function isActivated(): bool
    {
        return self::$activated;
    }

    public static function ensureModuleRegistered(): void
    {
        if (! class_exists(Voodbuilder::class)) {
            return;
        }

        if (Voodbuilder::modules()->has(FormsModule::ID)) {
            return;
        }

        Voodbuilder::registerModule(
            new FormsModule,
            enabled: self::moduleShouldBeEnabled(),
        );
    }

    public static function ensureEditorLabelsRegistered(): void
    {
        if (self::$labelsRegistered) {
            return;
        }

        GrapesJsEditorGate::registerLabelProvider(
            static fn (): array => VoodbuilderFormsEditorLabels::grapesJsLabels(),
        );

        self::$labelsRegistered = true;
    }

    public static function moduleShouldBeEnabled(): bool
    {
        return (bool) config('voodbuilder.modules.forms.enabled', true)
            && (bool) config('voodbuilder-forms.enabled', true)
            && Voodbuilder::can('pages.forms');
    }
}
