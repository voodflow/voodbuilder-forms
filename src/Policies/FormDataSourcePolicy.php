<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Voodflow\Vforms\Models\FormDataSource;

class FormDataSourcePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormDataSource');
    }

    public function view(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return $authUser->can('View:FormDataSource');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormDataSource');
    }

    public function update(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return $authUser->can('Update:FormDataSource');
    }

    public function delete(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return $authUser->can('Delete:FormDataSource');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormDataSource');
    }

    public function restore(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return $authUser->can('Restore:FormDataSource');
    }

    public function forceDelete(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return $authUser->can('ForceDelete:FormDataSource');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormDataSource');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormDataSource');
    }

    public function replicate(AuthUser $authUser, FormDataSource $formDataSource): bool
    {
        return $authUser->can('Replicate:FormDataSource');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormDataSource');
    }
}
