<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Voodflow\Vforms\Models\ModelIntegration;
use Voodflow\Vforms\Support\VformsAuthorization;

class ModelIntegrationPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'ViewAny:ModelIntegration');
    }

    public function view(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return VformsAuthorization::allows($authUser, 'View:ModelIntegration');
    }

    public function create(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'Create:ModelIntegration');
    }

    public function update(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return VformsAuthorization::allows($authUser, 'Update:ModelIntegration');
    }

    public function delete(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return VformsAuthorization::allows($authUser, 'Delete:ModelIntegration');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'DeleteAny:ModelIntegration');
    }

    public function restore(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return VformsAuthorization::allows($authUser, 'Restore:ModelIntegration');
    }

    public function forceDelete(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return VformsAuthorization::allows($authUser, 'ForceDelete:ModelIntegration');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'ForceDeleteAny:ModelIntegration');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'RestoreAny:ModelIntegration');
    }

    public function replicate(AuthUser $authUser, ModelIntegration $modelIntegration): bool
    {
        return VformsAuthorization::allows($authUser, 'Replicate:ModelIntegration');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'Reorder:ModelIntegration');
    }
}
