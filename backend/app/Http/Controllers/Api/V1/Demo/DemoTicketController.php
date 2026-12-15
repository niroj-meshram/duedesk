<?php

namespace App\Http\Controllers\Api\V1\Demo;

use App\Domain\Workspaces\Tenancy\CurrentWorkspace;
use App\Http\Controllers\Controller;
use App\Http\Resources\DemoTicketResource;
use App\Models\DemoTicket;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Practice endpoints for learn/tenancy only. Written the naive way: no workspace filter.
 */
class DemoTicketController extends Controller
{
    public function index(CurrentWorkspace $current): AnonymousResourceCollection
    {
        $tickets = DemoTicket::with('workspace')->orderBy('number')->orderBy('id')->get();

        return DemoTicketResource::collection($tickets)
            ->additional(['meta' => ['current_workspace' => $current->get()->name]]);
    }

    public function show(DemoTicket $demoTicket, CurrentWorkspace $current): DemoTicketResource
    {
        return (new DemoTicketResource($demoTicket->load('workspace')))
            ->additional(['meta' => ['current_workspace' => $current->get()->name]]);
    }
}
