<?php

namespace App\Domain\Workspaces\Tenancy;

use Illuminate\Database\Eloquent\Model;
use LogicException;

final class WorkspaceMismatch extends LogicException
{
    public static function onCreate(Model $model): self
    {
        return new self(sprintf('Cannot create %s for a workspace other than the current one.', $model::class));
    }

    public static function onMove(Model $model): self
    {
        return new self(sprintf('Cannot move %s to another workspace.', $model::class));
    }
}
