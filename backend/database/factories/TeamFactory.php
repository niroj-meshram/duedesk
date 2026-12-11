<?php

namespace Database\Factories;

use App\Domain\Workspaces\Enums\AssignmentMode;
use App\Models\Team;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => ucfirst(fake()->unique()->word()).' team',
            'assignment_mode' => AssignmentMode::Manual,
            'is_default' => false,
        ];
    }

    public function asDefault(): static
    {
        return $this->state(['is_default' => true]);
    }

    public function archived(): static
    {
        return $this->state(['archived_at' => now()]);
    }

    public function roundRobin(): static
    {
        return $this->state(['assignment_mode' => AssignmentMode::RoundRobin]);
    }

    public function leastBusy(): static
    {
        return $this->state(['assignment_mode' => AssignmentMode::LeastBusy]);
    }

    public function ledBy(User $lead): static
    {
        return $this->state(['lead_user_id' => $lead->id]);
    }
}
