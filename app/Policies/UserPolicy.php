<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::SUPER_ADMIN) ||
               $user->hasRole(Role::STATE_COORDINATOR) ||
               $user->hasRole(Role::NGO_ADMIN);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return true;
        }

        if ($user->id === $model->id) {
            return true;
        }

        if ($user->hasRole(Role::STATE_COORDINATOR)) {
            // Can see users in their state, primarily Light Bearers
            // Assuming strict hierarchy: Coordinator only sees Light Bearers in their state
            return $model->state_id === $user->state_id && $model->hasRole(Role::LIGHT_BEARER);
        }

        if ($user->hasRole(Role::NGO_ADMIN)) {
            // Can see users in their partner org
            return $model->partner_id === $user->partner_id;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(Role::SUPER_ADMIN) ||
               $user->hasRole(Role::STATE_COORDINATOR) ||
               $user->hasRole(Role::NGO_ADMIN);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model): bool
    {
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return true;
        }

        if ($user->id === $model->id) {
            return true; // Users can update their own profile (handled in ProfileController)
        }

        if ($user->hasRole(Role::STATE_COORDINATOR)) {
            return $model->state_id === $user->state_id && $model->hasRole(Role::LIGHT_BEARER);
        }

        if ($user->hasRole(Role::NGO_ADMIN)) {
            return $model->partner_id === $user->partner_id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        return $this->update($user, $model); // Same logic as update
    }
}
