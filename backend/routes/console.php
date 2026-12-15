<?php

use App\Domain\Workspaces\Tenancy\CurrentWorkspace;
use App\Domain\Workspaces\Tenancy\WorkspaceScope;
use App\Models\DemoTicket;
use App\Models\Workspace;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Phase 5 (practice branch only): how background work uses tenancy. There is no signed-in user here,
 * so nothing sets the current workspace. This is the pattern the SLA scheduler will follow.
 */
Artisan::command('demo:tickets-per-workspace', function (CurrentWorkspace $current) {
    $this->line('1) Without a workspace, a normal query fails closed:');
    try {
        DemoTicket::count();
    } catch (Throwable $e) {
        $this->error('   '.class_basename($e).': '.$e->getMessage());
    }

    $this->line('2) Bypass the filter on purpose to find work in every workspace:');
    $workspaceIds = DemoTicket::withoutGlobalScope(WorkspaceScope::class)->distinct()->pluck('workspace_id');
    $this->line('   Workspaces with tickets: '.$workspaceIds->implode(', '));

    $this->line('3) Then set each workspace before doing its work, so normal queries are safe again:');
    Workspace::whereIn('id', $workspaceIds)->orderBy('name')->get()->each(function (Workspace $workspace) use ($current) {
        $current->set($workspace);
        $this->line(sprintf('   %-10s %d tickets, highest number #%d', $workspace->name, DemoTicket::count(), DemoTicket::max('number')));
    });
})->purpose('Practice: show the bypass-then-set-workspace pattern for background work');
