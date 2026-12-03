<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CommunityGroup;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CommunityGroupPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CommunityGroup');
    }

    public function view(AuthUser $authUser, CommunityGroup $communityGroup): bool
    {
        return $authUser->can('View:CommunityGroup');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CommunityGroup');
    }

    public function update(AuthUser $authUser, CommunityGroup $communityGroup): bool
    {
        return $authUser->can('Update:CommunityGroup');
    }

    public function delete(AuthUser $authUser, CommunityGroup $communityGroup): bool
    {
        return $authUser->can('Delete:CommunityGroup');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CommunityGroup');
    }
}
