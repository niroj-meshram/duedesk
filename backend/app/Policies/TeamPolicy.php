<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

/**
 * Placeholder until roles and policies (dev_plan target 5): any member of the workspace may manage its teams.
 * Target 5 limits create and update to owners and admins (Role::canManageUsersAndTeams()).
 */
class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Team $team): bool
    {
        return $user->workspace_id === $team->workspace_id;
    }
}
