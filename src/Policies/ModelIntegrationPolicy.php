<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Voodflow\Vforms\Models\ModelIntegration;

class ModelIntegrationPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ModelIntegration');
    }

    public function view(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return $authUser->can('View:ModelIntegration');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ModelIntegration');
    }

    public function update(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return $authUser->can('Update:ModelIntegration');
    }

    public function delete(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return $authUser->can('Delete:ModelIntegration');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ModelIntegration');
    }

    public function restore(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return $authUser->can('Restore:ModelIntegration');
    }

    public function forceDelete(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return $authUser->can('ForceDelete:ModelIntegration');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ModelIntegration');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ModelIntegration');
    }

    public function replicate(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return $authUser->can('Replicate:ModelIntegration');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ModelIntegration');
    }
}
