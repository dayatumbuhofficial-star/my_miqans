<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ContentPlan;
use Illuminate\Auth\Access\HandlesAuthorization;

class ContentPlanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ContentPlan');
    }

    public function view(AuthUser $authUser, ContentPlan $contentPlan): bool
    {
        return $authUser->can('View:ContentPlan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ContentPlan');
    }

    public function update(AuthUser $authUser, ContentPlan $contentPlan): bool
    {
        return $authUser->can('Update:ContentPlan');
    }

    public function delete(AuthUser $authUser, ContentPlan $contentPlan): bool
    {
        return $authUser->can('Delete:ContentPlan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ContentPlan');
    }

    public function restore(AuthUser $authUser, ContentPlan $contentPlan): bool
    {
        return $authUser->can('Restore:ContentPlan');
    }

    public function forceDelete(AuthUser $authUser, ContentPlan $contentPlan): bool
    {
        return $authUser->can('ForceDelete:ContentPlan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ContentPlan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ContentPlan');
    }

    public function replicate(AuthUser $authUser, ContentPlan $contentPlan): bool
    {
        return $authUser->can('Replicate:ContentPlan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ContentPlan');
    }

}