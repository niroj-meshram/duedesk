<?php

namespace App\Domain\Workspaces\Enums;

enum AssignmentMode: string
{
    case Manual = 'manual';
    case RoundRobin = 'round_robin';
    case LeastBusy = 'least_busy';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::RoundRobin => 'Round-robin',
            self::LeastBusy => 'Least busy',
        };
    }
}
