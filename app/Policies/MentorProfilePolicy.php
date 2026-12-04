<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MentorProfile;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MentorProfilePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MentorProfile');
    }

    public function view(AuthUser $authUser, MentorProfile $mentorProfile): bool
    {
        return $authUser->can('View:MentorProfile');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MentorProfile');
    }

    public function update(AuthUser $authUser, MentorProfile $mentorProfile): bool
    {
        return $authUser->can('Update:MentorProfile');
    }

    public function delete(AuthUser $authUser, MentorProfile $mentorProfile): bool
    {
        return $authUser->can('Delete:MentorProfile');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MentorProfile');
    }
}
