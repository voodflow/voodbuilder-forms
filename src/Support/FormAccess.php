<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Models\Form;

/**
 * Visibility rules for managed forms.
 *
 * - available_in_editor: page-editor blocks + public front runtime
 * - fillable_in_admin: Filament "Fill form" UI + authenticated admin runtime
 *
 * A form can be admin-only, editor/front-only, or both.
 */
final class FormAccess
{
    public static function availableInEditor(Form $form): bool
    {
        return (bool) ($form->settings()['available_in_editor'] ?? true);
    }

    public static function fillableInAdmin(Form $form): bool
    {
        return (bool) ($form->settings()['fillable_in_admin'] ?? false);
    }

    /** Public (unauthenticated) schema/submit/lookup/check. */
    public static function allowsPublicRuntime(Form $form): bool
    {
        return $form->enabled && self::availableInEditor($form);
    }

    /** Authenticated admin fill runtime. */
    public static function allowsAdminRuntime(Form $form): bool
    {
        return $form->enabled && self::fillableInAdmin($form);
    }
}
