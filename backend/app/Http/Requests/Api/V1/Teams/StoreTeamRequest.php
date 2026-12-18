<?php

namespace App\Http\Requests\Api\V1\Teams;

use App\Domain\Workspaces\Enums\AssignmentMode;
use App\Models\Team;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks the shape of the input. Whether the lead and members belong to this workspace is checked by CreateTeam.
 */
class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Team::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'assignment_mode' => ['sometimes', 'nullable', Rule::enum(AssignmentMode::class)],
            'lead_user_id' => ['sometimes', 'nullable', 'integer:strict', 'min:1'],
            'member_ids' => ['sometimes', 'array', 'list'],
            'member_ids.*' => ['integer:strict', 'min:1', 'distinct'],
        ];
    }
}
