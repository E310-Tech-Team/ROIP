<?php

namespace App\Policies;

use App\Models\Initiative;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class InitiativePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // Everyone can see list of initiatives (to select from)
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Initiative $initiative): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(Role::SUPER_ADMIN);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Initiative $initiative): bool
    {
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return true;
        }

        if ($user->hasRole(Role::INITIATIVE_ADMIN) && $initiative->assignedUsers->contains($user->id)) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Initiative $initiative): bool
    {
        return $user->hasRole(Role::SUPER_ADMIN);
    }
}
