<?php

namespace App\Domain\Workspaces\Actions;

use App\Domain\Workspaces\Enums\AssignmentMode;
use App\Domain\Workspaces\Support\WorkspaceUserIds;
use App\Models\Team;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateTeam
{
    public function __construct(private WorkspaceUserIds $workspaceUsers) {}

    /**
     * Applies any mix of changes to a team. Every rule is checked before anything is written, so a refused
     * change leaves the team as it was. Only the keys present in $data change; a null lead_user_id clears the lead.
     *
     * @param  array{name?: string, assignment_mode?: string, lead_user_id?: positive-int|null, member_ids?: list<positive-int>, archived?: bool, is_default?: bool}  $data
     *
     * @throws ValidationException
     */
    public function handle(Team $team, array $data): Team
    {
        $leadChanged = array_key_exists('lead_user_id', $data);
        $leadId = $leadChanged ? $data['lead_user_id'] : $team->lead_user_id;
        $memberIds = isset($data['member_ids']) ? array_values(array_unique($data['member_ids'])) : null;
        $archive = $data['archived'] ?? null;
        $isDefault = $data['is_default'] ?? null;

        $this->ensureAllowed($team, $leadChanged, $leadId, $memberIds, $archive, $isDefault);

        return DB::transaction(function () use ($team, $data, $leadChanged, $leadId, $memberIds, $archive, $isDefault) {
            if (isset($data['name'])) {
                $team->name = $data['name'];
            }
            if (isset($data['assignment_mode'])) {
                $team->assignment_mode = AssignmentMode::from($data['assignment_mode']);
            }
            if ($leadChanged) {
                $team->lead_user_id = $leadId;
            }
            if ($archive !== null) {
                $team->archived_at = $archive ? ($team->archived_at ?? CarbonImmutable::now()) : null;
            }
            if ($isDefault === true && ! $team->is_default) {
                $this->takeDefaultFromCurrentHolder($team);
                $team->is_default = true;
            }
            $team->save();

            if ($memberIds !== null) {
                $team->members()->sync($this->withNewLead($memberIds, $leadChanged, $leadId));
            } elseif ($leadChanged && $leadId !== null) {
                $team->members()->syncWithoutDetaching([$leadId]);
            }

            return $team->load(['lead', 'members']);
        });
    }

    /**
     * @param  list<int>|null  $memberIds
     *
     * @throws ValidationException
     */
    private function ensureAllowed(Team $team, bool $leadChanged, ?int $leadId, ?array $memberIds, ?bool $archive, ?bool $isDefault): void
    {
        $errors = [];

        if ($leadChanged && $leadId !== null && $this->workspaceUsers->outsiders([$leadId]) !== []) {
            $errors['lead_user_id'] = 'The lead must be a user of this workspace.';
        }

        if ($memberIds !== null) {
            if ($this->workspaceUsers->outsiders($memberIds) !== []) {
                $errors['member_ids'] = 'Every member must be a user of this workspace.';
            } elseif (! $leadChanged && $leadId !== null && ! in_array($leadId, $memberIds, true)) {
                $errors['member_ids'] = 'The team lead must stay a member. Choose a new lead first.';
            }
        }

        $willBeDefault = $team->is_default || $isDefault === true;
        $willBeArchived = $archive ?? $team->archived_at !== null;

        if ($team->is_default && $isDefault === false) {
            $errors['is_default'] = 'A workspace always has a default team. Make another team the default instead.';
        } elseif ($willBeDefault && $willBeArchived) {
            if ($team->is_default) {
                $errors['archived'] = 'The default team cannot be archived. Make another team the default first.';
            } else {
                $errors['is_default'] = 'An archived team cannot be the default. Unarchive it first.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * The workspace row lock makes two "make default" changes wait for each other, so neither trips the
     * one-default-per-workspace index. The update goes through the Team scope, so it only touches this workspace.
     */
    private function takeDefaultFromCurrentHolder(Team $team): void
    {
        Workspace::query()->whereKey($team->workspace_id)->lockForUpdate()->first();

        Team::query()->where('is_default', true)->update(['is_default' => false]);
    }

    /**
     * @param  list<int>  $memberIds
     * @return list<int>
     */
    private function withNewLead(array $memberIds, bool $leadChanged, ?int $leadId): array
    {
        if ($leadChanged && $leadId !== null && ! in_array($leadId, $memberIds, true)) {
            $memberIds[] = $leadId;
        }

        return $memberIds;
    }
}
