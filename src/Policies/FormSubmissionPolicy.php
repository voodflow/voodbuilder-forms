<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\FormAccessControl;

/**
 * Filament Shield-compatible policy for form submissions.
 */
class FormSubmissionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormSubmission');
    }

    public function view(AuthUser $authUser, FormSubmission $submission): bool
    {
        if (! $authUser->can('View:FormSubmission')) {
            return false;
        }

        $form = $submission->form;
        if ($form === null) {
            return false;
        }

        return FormAccessControl::allowsViewSubmissions($form, $authUser);
    }

    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser, FormSubmission $submission): bool
    {
        return $authUser->can('Update:FormSubmission');
    }

    public function delete(AuthUser $authUser, FormSubmission $submission): bool
    {
        return $authUser->can('Delete:FormSubmission');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormSubmission');
    }

    public function restore(AuthUser $authUser, FormSubmission $submission): bool
    {
        return $authUser->can('Restore:FormSubmission');
    }

    public function forceDelete(AuthUser $authUser, FormSubmission $submission): bool
    {
        return $authUser->can('ForceDelete:FormSubmission');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormSubmission');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormSubmission');
    }
}
