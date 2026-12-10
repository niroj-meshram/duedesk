<?php

namespace App\Domain\Workspaces\Tenancy;

use App\Models\Workspace;

final class CurrentWorkspace
{
    private ?Workspace $workspace = null;

    public function set(Workspace $workspace): void
    {
        $this->workspace = $workspace;
    }

    public function get(): Workspace
    {
        return $this->workspace ?? throw new MissingWorkspaceContext;
    }

    public function id(): int
    {
        return $this->get()->id;
    }

    public function has(): bool
    {
        return $this->workspace !== null;
    }
}
