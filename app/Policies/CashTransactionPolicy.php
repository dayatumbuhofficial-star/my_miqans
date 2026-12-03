<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CashTransaction;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CashTransactionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CashTransaction');
    }

    public function view(AuthUser $authUser, CashTransaction $cashTransaction): bool
    {
        return $authUser->can('View:CashTransaction');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CashTransaction');
    }

    public function update(AuthUser $authUser, CashTransaction $cashTransaction): bool
    {
        return $authUser->can('Update:CashTransaction');
    }

    public function delete(AuthUser $authUser, CashTransaction $cashTransaction): bool
    {
        return $authUser->can('Delete:CashTransaction');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CashTransaction');
    }
}
