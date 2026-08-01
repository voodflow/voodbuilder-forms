<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms;

use Voodflow\Voodbuilder\Modules\Forms\FormsModule;
use Voodflow\Voodbuilder\Support\Editor\EditorGate;
use Voodflow\Voodbuilder\Voodbuilder;
use Voodflow\VoodbuilderForms\Support\VoodbuilderFormsEditorLabels;

/**
 * Runtime activation for the Filament plugin.
 *
 * Installing the Composer package alone is not enough: the host must register
 * VoodbuilderFormsPlugin on a Filament panel (unless auto_register_module is on).
 *
 * Soft-gates: every VoodBuilder touch is behind class_exists(). Forms CRUD and
 * public runtime still work when VoodBuilder is absent (standalone).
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

    public static function isEnabled(): bool
    {
        return self::moduleShouldBeEnabled();
    }

    public static function ensureModuleRegistered(): void
    {
        if ((bool) config('voodbuilder-forms.standalone', false)) {
            return;
        }

        if (! class_exists(Voodbuilder::class) || ! class_exists(FormsModule::class)) {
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

        if (! class_exists(EditorGate::class)) {
            return;
        }

        EditorGate::registerLabelProvider(
            static fn (): array => VoodbuilderFormsEditorLabels::grapesJsLabels(),
        );

        self::$labelsRegistered = true;
    }

    public static function moduleShouldBeEnabled(): bool
    {
        if (! (bool) config('voodbuilder-forms.enabled', true)) {
            return false;
        }

        if ((bool) config('voodbuilder-forms.standalone', false)) {
            return true;
        }

        if (! class_exists(Voodbuilder::class)) {
            // Standalone-capable: Filament admin + runtime without editor module.
            return true;
        }

        return (bool) config('voodbuilder.modules.forms.enabled', true)
            && Voodbuilder::can('pages.forms');
    }
}
