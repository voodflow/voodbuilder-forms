<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormAccessControl;
use Voodflow\Vforms\Support\VformsAuthorization;

/**
 * Filament Shield-compatible policy for managed forms.
 *
 * Without Shield: any Filament panel user can manage forms (auto driver).
 * With Shield: named abilities (`ViewAny:Form`, …) are required.
 * Delete also honours per-form on_delete policy (block / soft-keep / cascade).
 */
class FormPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'ViewAny:Form');
    }

    public function view(AuthUser $authUser, Form $form): bool
    {
        return VformsAuthorization::allows($authUser, 'View:Form');
    }

    public function create(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'Create:Form');
    }

    public function update(AuthUser $authUser, Form $form): bool
    {
        return VformsAuthorization::allows($authUser, 'Update:Form');
    }

    public function delete(AuthUser $authUser, Form $form): bool
    {
        if (! VformsAuthorization::allows($authUser, 'Delete:Form')) {
            return false;
        }

        return FormAccessControl::assertCanDeleteForm($form)['ok'];
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'DeleteAny:Form');
    }

    public function restore(AuthUser $authUser, Form $form): bool
    {
        return VformsAuthorization::allows($authUser, 'Restore:Form');
    }

    public function forceDelete(AuthUser $authUser, Form $form): bool
    {
        return VformsAuthorization::allows($authUser, 'ForceDelete:Form');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'ForceDeleteAny:Form');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'RestoreAny:Form');
    }

    public function replicate(AuthUser $authUser, Form $form): bool
    {
        return VformsAuthorization::allows($authUser, 'Replicate:Form');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'Reorder:Form');
    }
}
