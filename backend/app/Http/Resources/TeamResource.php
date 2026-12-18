<?php

namespace App\Http\Resources;

use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Expects lead and members to be eager loaded.
 *
 * @mixin Team
 */
class TeamResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'assignment_mode' => $this->assignment_mode->value,
            'assignment_mode_label' => $this->assignment_mode->label(),
            'is_default' => $this->is_default,
            'archived_at' => $this->archived_at?->toIso8601ZuluString(),
            'lead' => $this->lead === null ? null : ['id' => $this->lead->id, 'name' => $this->lead->name],
            'members' => $this->members
                ->sortBy([['name', 'asc'], ['id', 'asc']])
                ->map(fn (User $member) => ['id' => $member->id, 'name' => $member->name])
                ->values(),
            'members_count' => $this->members->count(),
        ];
    }
}
