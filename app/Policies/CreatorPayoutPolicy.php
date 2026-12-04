<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CreatorPayout;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CreatorPayoutPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CreatorPayout');
    }

    public function view(AuthUser $authUser, CreatorPayout $creatorPayout): bool
    {
        return $authUser->can('View:CreatorPayout');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CreatorPayout');
    }

    public function update(AuthUser $authUser, CreatorPayout $creatorPayout): bool
    {
        return $authUser->can('Update:CreatorPayout');
    }

    public function delete(AuthUser $authUser, CreatorPayout $creatorPayout): bool
    {
        return $authUser->can('Delete:CreatorPayout');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CreatorPayout');
    }

    public function restore(AuthUser $authUser, CreatorPayout $creatorPayout): bool
    {
        return $authUser->can('Restore:CreatorPayout');
    }

    public function forceDelete(AuthUser $authUser, CreatorPayout $creatorPayout): bool
    {
        return $authUser->can('ForceDelete:CreatorPayout');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CreatorPayout');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CreatorPayout');
    }

    public function replicate(AuthUser $authUser, CreatorPayout $creatorPayout): bool
    {
        return $authUser->can('Replicate:CreatorPayout');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CreatorPayout');
    }
}
