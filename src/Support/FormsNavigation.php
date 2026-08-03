<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Shared Filament navigation helpers.
 *
 * Vforms always uses its own navigation group — never nested under a companion.
 */
final class FormsNavigation
{
    public static function group(): string
    {
        return (string) __('vforms::forms.navigation.group');
    }
}
