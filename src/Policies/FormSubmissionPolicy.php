<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\FormAccessControl;
use Voodflow\Vforms\Support\VformsAuthorization;

/**
 * Filament Shield-compatible policy for form submissions.
 *
 * Without Shield: panel users can view/manage submissions (auto driver).
 * With Shield: named abilities are required. Viewing a submission still
 * respects per-form access settings via FormAccessControl.
 */
class FormSubmissionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'ViewAny:FormSubmission');
    }

    public function view(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        if (! VformsAuthorization::allows($authUser, 'View:FormSubmission')) {
            return false;
        }

        $form = $formSubmission->form;

        if ($form === null) {
            return false;
        }

        return FormAccessControl::allowsViewSubmissions($form, $authUser);
    }

    /**
     * Submissions are created by the public form endpoint, never from the panel.
     */
    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        return VformsAuthorization::allows($authUser, 'Update:FormSubmission');
    }

    public function delete(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        return VformsAuthorization::allows($authUser, 'Delete:FormSubmission');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'DeleteAny:FormSubmission');
    }

    public function restore(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        return VformsAuthorization::allows($authUser, 'Restore:FormSubmission');
    }

    public function forceDelete(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        return VformsAuthorization::allows($authUser, 'ForceDelete:FormSubmission');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'ForceDeleteAny:FormSubmission');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'RestoreAny:FormSubmission');
    }

    public function replicate(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        return VformsAuthorization::allows($authUser, 'Replicate:FormSubmission');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return VformsAuthorization::allows($authUser, 'Reorder:FormSubmission');
    }
}
