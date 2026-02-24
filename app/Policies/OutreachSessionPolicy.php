<?php

namespace App\Policies;

use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OutreachSessionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Handled in Controller query scopes usually, but for gate check:
        return true; 
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, OutreachSession $outreachSession): bool
    {
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return true;
        }

        if ($user->hasRole(Role::LIGHT_BEARER)) {
            return $outreachSession->user_id === $user->id;
        }

        if ($user->hasRole(Role::STATE_COORDINATOR)) {
            // Check if session location is in user's state
            // Assuming location->state_id matches user->state_id
            // Note: OutreachSession links to Location. Location has state_id.
            return ($outreachSession->report_state_id ?? $outreachSession->location->state_id) === $user->state_id;
        }

        if ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            return $outreachSession->initiative->assignedUsers->contains($user->id);
        }

        if ($user->hasRole(Role::PARTNER_ADMIN)) {
            // Check if the user who created the session belongs to the same partner
            return $outreachSession->user->partner_id === $user->partner_id;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, OutreachSession $outreachSession): bool
    {
        return $user->hasRole(Role::SUPER_ADMIN);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, OutreachSession $outreachSession): bool
    {
        return $user->hasRole(Role::SUPER_ADMIN);
    }
}
