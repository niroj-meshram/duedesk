<?php

namespace App\Http\Middleware;

use App\Domain\Workspaces\Tenancy\CurrentWorkspace;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentWorkspace
{
    public function __construct(private readonly CurrentWorkspace $currentWorkspace) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->currentWorkspace->set($user->workspace);
        }

        return $next($request);
    }
}
