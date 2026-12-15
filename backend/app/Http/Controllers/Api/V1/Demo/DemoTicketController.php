<?php

namespace App\Http\Controllers\Api\V1\Demo;

use App\Domain\Workspaces\Tenancy\CurrentWorkspace;
use App\Http\Controllers\Controller;
use App\Http\Resources\DemoTicketResource;
use App\Models\DemoTicket;
use Illuminate\Http\Request;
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

    /**
     * Creates a ticket with the next number. workspace_id may be sent on purpose, to try creating for another company.
     */
    public function store(Request $request, CurrentWorkspace $current): DemoTicketResource
    {
        $attributes = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email'],
            'workspace_id' => ['sometimes', 'integer'],
        ]);

        $ticket = DemoTicket::create([...$attributes, 'number' => (int) DemoTicket::max('number') + 1]);

        return (new DemoTicketResource($ticket->load('workspace')))
            ->additional(['meta' => ['current_workspace' => $current->get()->name]]);
    }

    /**
     * Changes the subject, or tries to move the ticket to another company with workspace_id.
     */
    public function update(Request $request, DemoTicket $demoTicket, CurrentWorkspace $current): DemoTicketResource
    {
        $attributes = $request->validate([
            'subject' => ['sometimes', 'string', 'max:255'],
            'workspace_id' => ['sometimes', 'integer'],
        ]);

        $demoTicket->update($attributes);

        return (new DemoTicketResource($demoTicket->load('workspace')))
            ->additional(['meta' => ['current_workspace' => $current->get()->name]]);
    }
}
