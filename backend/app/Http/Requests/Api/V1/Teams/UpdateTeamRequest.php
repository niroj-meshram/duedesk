<?php

namespace App\Http\Requests\Api\V1\Teams;

use App\Domain\Workspaces\Enums\AssignmentMode;
use App\Models\Team;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Every field is optional; only the fields sent are changed. Sending lead_user_id as null clears the lead.
 * The rules that depend on the team's current state (default, lead, workspace users) live in UpdateTeam.
 */
class UpdateTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        return $team instanceof Team && ($this->user()?->can('update', $team) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'assignment_mode' => ['sometimes', 'required', Rule::enum(AssignmentMode::class)],
            'lead_user_id' => ['sometimes', 'nullable', 'integer:strict', 'min:1'],
            'member_ids' => ['sometimes', 'array', 'list'],
            'member_ids.*' => ['integer:strict', 'min:1', 'distinct'],
            'archived' => ['sometimes', 'boolean:strict'],
            'is_default' => ['sometimes', 'boolean:strict'],
        ];
    }
}
