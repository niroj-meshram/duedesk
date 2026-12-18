<?php

namespace App\Domain\Workspaces\Support;

use App\Domain\Workspaces\Tenancy\CurrentWorkspace;

/**
 * Users are not scoped by BelongsToWorkspace (see ADR 0001), so any user id that arrives from a request
 * must be checked against the current workspace before it is linked to workspace data.
 */
class WorkspaceUserIds
{
    public function __construct(private CurrentWorkspace $currentWorkspace) {}

    /**
     * Returns the ids of the given list that are not users of the current workspace.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function outsiders(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $found = $this->currentWorkspace->get()->users()->whereKey($ids)->pluck('id')->all();

        return array_values(array_diff($ids, $found));
    }
}
