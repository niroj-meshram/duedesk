<?php

namespace App\Domain\Workspaces\Actions;

use App\Domain\Workspaces\Enums\Role;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterWorkspaceOwner
{
    /**
     * @param  array{name: string, email: string, password: string, company_name: string, timezone?: string|null}  $data
     */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $workspace = new Workspace([
                'name' => $data['company_name'],
                'timezone' => $data['timezone'] ?? 'UTC',
                'sender_name' => $data['company_name'].' Support',
            ]);
            $workspace->slug = $this->uniqueSlug($data['company_name']);
            $workspace->save();

            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->workspace_id = $workspace->id;
            $user->role = Role::Owner;
            $user->save();

            return $user->setRelation('workspace', $workspace);
        });
    }

    private function uniqueSlug(string $companyName): string
    {
        $base = Str::limit(Str::slug($companyName), 50, '') ?: 'workspace';
        $slug = $base;
        $suffix = 2;

        while (Workspace::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
