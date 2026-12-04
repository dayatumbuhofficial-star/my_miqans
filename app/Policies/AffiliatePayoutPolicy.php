<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AffiliatePayout;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AffiliatePayoutPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AffiliatePayout');
    }

    public function view(AuthUser $authUser, AffiliatePayout $affiliatePayout): bool
    {
        return $authUser->can('View:AffiliatePayout');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AffiliatePayout');
    }

    public function update(AuthUser $authUser, AffiliatePayout $affiliatePayout): bool
    {
        return $authUser->can('Update:AffiliatePayout');
    }

    public function delete(AuthUser $authUser, AffiliatePayout $affiliatePayout): bool
    {
        return $authUser->can('Delete:AffiliatePayout');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AffiliatePayout');
    }

    public function restore(AuthUser $authUser, AffiliatePayout $affiliatePayout): bool
    {
        return $authUser->can('Restore:AffiliatePayout');
    }

    public function forceDelete(AuthUser $authUser, AffiliatePayout $affiliatePayout): bool
    {
        return $authUser->can('ForceDelete:AffiliatePayout');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AffiliatePayout');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AffiliatePayout');
    }

    public function replicate(AuthUser $authUser, AffiliatePayout $affiliatePayout): bool
    {
        return $authUser->can('Replicate:AffiliatePayout');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AffiliatePayout');
    }
}
