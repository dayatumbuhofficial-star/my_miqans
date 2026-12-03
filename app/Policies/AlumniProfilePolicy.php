<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AlumniProfile;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AlumniProfilePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AlumniProfile');
    }

    public function view(AuthUser $authUser, AlumniProfile $alumniProfile): bool
    {
        return $authUser->can('View:AlumniProfile');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AlumniProfile');
    }

    public function update(AuthUser $authUser, AlumniProfile $alumniProfile): bool
    {
        return $authUser->can('Update:AlumniProfile');
    }

    public function delete(AuthUser $authUser, AlumniProfile $alumniProfile): bool
    {
        return $authUser->can('Delete:AlumniProfile');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AlumniProfile');
    }

    public function restore(AuthUser $authUser, AlumniProfile $alumniProfile): bool
    {
        return $authUser->can('Restore:AlumniProfile');
    }

    public function forceDelete(AuthUser $authUser, AlumniProfile $alumniProfile): bool
    {
        return $authUser->can('ForceDelete:AlumniProfile');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AlumniProfile');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AlumniProfile');
    }

    public function replicate(AuthUser $authUser, AlumniProfile $alumniProfile): bool
    {
        return $authUser->can('Replicate:AlumniProfile');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AlumniProfile');
    }
}
