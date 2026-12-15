<?php

namespace App\Domain\Workspaces\Tenancy;

use LogicException;

final class MissingWorkspaceContext extends LogicException
{
    public function __construct()
    {
        parent::__construct('No current workspace is set. Workspace data can only be used inside a signed-in request or a job that sets its workspace.');
    }
}
