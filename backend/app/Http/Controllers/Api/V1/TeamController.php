<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Workspaces\Actions\CreateTeam;
use App\Domain\Workspaces\Actions\UpdateTeam;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teams\StoreTeamRequest;
use App\Http\Requests\Api\V1\Teams\UpdateTeamRequest;
use App\Http\Resources\TeamResource;
use App\Models\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TeamController extends Controller
{
    /**
     * Active teams by name; include_archived=true adds archived ones.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Team::class);

        $teams = Team::query()
            ->with(['lead', 'members'])
            ->unless($request->boolean('include_archived'), fn ($query) => $query->active())
            ->orderBy('name')
            ->orderBy('id')
            ->cursorPaginate(25)
            ->withQueryString();

        return TeamResource::collection($teams);
    }

    public function store(StoreTeamRequest $request, CreateTeam $createTeam): JsonResponse
    {
        /** @var array{name: string, assignment_mode?: string|null, lead_user_id?: positive-int|null, member_ids?: list<positive-int>} $data */
        $data = $request->validated();

        return (new TeamResource($createTeam->handle($data)))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateTeamRequest $request, Team $team, UpdateTeam $updateTeam): TeamResource
    {
        /** @var array{name?: string, assignment_mode?: string, lead_user_id?: positive-int|null, member_ids?: list<positive-int>, archived?: bool, is_default?: bool} $data */
        $data = $request->validated();

        return new TeamResource($updateTeam->handle($team, $data));
    }
}
