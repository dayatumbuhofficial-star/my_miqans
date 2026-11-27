<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TrackingPixel;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class TrackingPixelPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TrackingPixel');
    }

    public function view(AuthUser $authUser, TrackingPixel $trackingPixel): bool
    {
        return $authUser->can('View:TrackingPixel');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TrackingPixel');
    }

    public function update(AuthUser $authUser, TrackingPixel $trackingPixel): bool
    {
        return $authUser->can('Update:TrackingPixel');
    }

    public function delete(AuthUser $authUser, TrackingPixel $trackingPixel): bool
    {
        return $authUser->can('Delete:TrackingPixel');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TrackingPixel');
    }

    public function restore(AuthUser $authUser, TrackingPixel $trackingPixel): bool
    {
        return $authUser->can('Restore:TrackingPixel');
    }

    public function forceDelete(AuthUser $authUser, TrackingPixel $trackingPixel): bool
    {
        return $authUser->can('ForceDelete:TrackingPixel');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TrackingPixel');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TrackingPixel');
    }

    public function replicate(AuthUser $authUser, TrackingPixel $trackingPixel): bool
    {
        return $authUser->can('Replicate:TrackingPixel');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TrackingPixel');
    }
}
