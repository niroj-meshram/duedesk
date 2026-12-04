<?php

namespace App\Domain\Workspaces\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Agent = 'agent';
    case LightAgent = 'light_agent';

    public function canManageUsersAndTeams(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canManageSettings(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canDeleteWorkspace(): bool
    {
        return $this === self::Owner;
    }

    public function canViewAllTeams(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canReplyToCustomers(): bool
    {
        return $this !== self::LightAgent;
    }

    public function canAddInternalNotes(): bool
    {
        return true;
    }

    public function canChangeTicketFields(): bool
    {
        return $this !== self::LightAgent;
    }

    public function canAssign(): bool
    {
        return $this !== self::LightAgent;
    }

    public function canMergeTickets(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Agent => 'Agent',
            self::LightAgent => 'Light agent',
        };
    }
}
