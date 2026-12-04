<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class MeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'timezone' => $this->timezone ?? $this->workspace->timezone,
            'workspace' => [
                'id' => $this->workspace->id,
                'name' => $this->workspace->name,
                'slug' => $this->workspace->slug,
                'timezone' => $this->workspace->timezone,
                'inbound_address' => $this->workspace->inbound_address,
            ],
            'permissions' => [
                'manage_users_and_teams' => $this->role->canManageUsersAndTeams(),
                'manage_settings' => $this->role->canManageSettings(),
                'reply_to_customers' => $this->role->canReplyToCustomers(),
                'merge_tickets' => $this->role->canMergeTickets(),
                'delete_workspace' => $this->role->canDeleteWorkspace(),
            ],
        ];
    }
}
