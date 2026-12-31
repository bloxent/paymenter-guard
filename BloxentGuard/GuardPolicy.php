<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use App\Models\User;
use App\Policies\BasePolicy;
use Illuminate\Database\Eloquent\Model;
use Paymenter\Extensions\Others\BloxentGuard\Models\Block;

class GuardPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('admin.bxguard.view');
    }

    public function view(User $user, Model $one): bool
    {
        return $user->hasPermission('admin.bxguard.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('admin.bxguard.update');
    }

    public function update(User $user, Model $one): bool
    {
        return $user->hasPermission('admin.bxguard.update');
    }

    /** Only blocks are deleted by hand. What was found and what was asked for stays readable. */
    public function delete(User $user, Model $one): bool
    {
        return $one instanceof Block && $user->hasPermission('admin.bxguard.update');
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
