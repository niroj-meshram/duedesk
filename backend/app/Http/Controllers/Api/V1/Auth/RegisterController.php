<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Workspaces\Actions\RegisterWorkspaceOwner;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Resources\MeResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request, RegisterWorkspaceOwner $register): JsonResponse
    {
        /** @var array{name: string, email: string, password: string, company_name: string, timezone?: string|null} $data */
        $data = $request->validated();

        $user = $register->handle($data);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new MeResource($user))
            ->response()
            ->setStatusCode(201);
    }
}
