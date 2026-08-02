<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

/**
 * Shared Filament navigation helpers — soft-gate companion branding.
 */
final class FormsNavigation
{
    public static function group(): string
    {
        if (VoodbuilderIntegration::enabled()) {
            return (string) __('voodbuilder-forms::forms.navigation.group');
        }

        return (string) __('voodbuilder-forms::forms.navigation.group_standalone');
    }
}
