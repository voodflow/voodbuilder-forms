<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Voodflow\Vforms\Models\FormDataSource;
use Voodflow\Vforms\Support\VformsAuthorization;

class FormDataSourcePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'ViewAny:FormDataSource');
    }

    public function view(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return VformsAuthorization::allows($authUser, 'View:FormDataSource');
    }

    public function create(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'Create:FormDataSource');
    }

    public function update(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return VformsAuthorization::allows($authUser, 'Update:FormDataSource');
    }

    public function delete(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return VformsAuthorization::allows($authUser, 'Delete:FormDataSource');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'DeleteAny:FormDataSource');
    }

    public function restore(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return VformsAuthorization::allows($authUser, 'Restore:FormDataSource');
    }

    public function forceDelete(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return VformsAuthorization::allows($authUser, 'ForceDelete:FormDataSource');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'ForceDeleteAny:FormDataSource');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'RestoreAny:FormDataSource');
    }

    public function replicate(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return VformsAuthorization::allows($authUser, 'Replicate:FormDataSource');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'Reorder:FormDataSource');
    }
}
