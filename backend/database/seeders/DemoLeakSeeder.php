<?php

namespace Database\Seeders;

use App\Models\DemoTicket;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;

/**
 * Two workspaces with the same ticket numbers, to show what leaks without tenancy.
 * Practice data for learn/tenancy only: real company names, fake .test emails. Never merged.
 *
 * Log in as agent@microsoft.test or agent@google.test, password "password".
 */
class DemoLeakSeeder extends Seeder
{
    public function run(): void
    {
        // Google is seeded first on purpose: an unfiltered lookup of #1002 then finds Google's ticket.
        $this->seedWorkspace('Google', 'google', [
            1001 => 'Payroll export rejected by the bank',
            1002 => 'Refund for Workspace plan',
            1003 => 'Change billing contact to finance team',
            1010 => 'Only Google has a ticket with this number',
        ]);

        $this->seedWorkspace('Microsoft', 'microsoft', [
            1001 => 'Invoice export drops the VAT column',
            1002 => 'Teams meeting link not working',
            1003 => 'Cannot add a second admin',
        ]);
    }

    /**
     * @param  array<int, string>  $tickets  ticket number => subject
     */
    private function seedWorkspace(string $name, string $slug, array $tickets): void
    {
        $workspace = Workspace::factory()->create(['name' => $name, 'slug' => $slug]);

        User::factory()->for($workspace)->create([
            'name' => "{$name} Agent",
            'email' => "agent@{$slug}.test",
        ]);

        foreach ($tickets as $number => $subject) {
            DemoTicket::create([
                'workspace_id' => $workspace->id,
                'number' => $number,
                'subject' => $subject,
                'customer_email' => "customer{$number}@{$slug}-customer.test",
            ]);
        }
    }
}
