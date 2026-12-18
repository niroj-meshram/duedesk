<?php

namespace App\Domain\Workspaces\Actions;

use App\Domain\Workspaces\Enums\AssignmentMode;
use App\Domain\Workspaces\Support\WorkspaceUserIds;
use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateTeam
{
    public function __construct(private WorkspaceUserIds $workspaceUsers) {}

    /**
     * Creates a team in the current workspace. The lead is always added to the members (FR-TM-03).
     *
     * @param  array{name: string, assignment_mode?: string|null, lead_user_id?: positive-int|null, member_ids?: list<positive-int>}  $data
     *
     * @throws ValidationException
     */
    public function handle(array $data): Team
    {
        $leadId = $data['lead_user_id'] ?? null;
        $memberIds = array_values(array_unique($data['member_ids'] ?? []));

        $errors = [];
        if ($leadId !== null && $this->workspaceUsers->outsiders([$leadId]) !== []) {
            $errors['lead_user_id'] = 'The lead must be a user of this workspace.';
        }
        if ($this->workspaceUsers->outsiders($memberIds) !== []) {
            $errors['member_ids'] = 'Every member must be a user of this workspace.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($leadId !== null && ! in_array($leadId, $memberIds, true)) {
            $memberIds[] = $leadId;
        }

        return DB::transaction(function () use ($data, $leadId, $memberIds) {
            $team = new Team([
                'name' => $data['name'],
                'assignment_mode' => AssignmentMode::from($data['assignment_mode'] ?? AssignmentMode::Manual->value),
            ]);
            $team->lead_user_id = $leadId;
            $team->save();

            $team->members()->attach($memberIds);

            return $team->load(['lead', 'members']);
        });
    }
}
