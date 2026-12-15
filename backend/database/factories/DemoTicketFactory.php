<?php

namespace Database\Factories;

use App\Models\DemoTicket;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DemoTicket>
 */
class DemoTicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'number' => fake()->unique()->numberBetween(1001, 9999),
            'subject' => fake()->sentence(5),
            'customer_email' => fake()->safeEmail(),
        ];
    }
}
