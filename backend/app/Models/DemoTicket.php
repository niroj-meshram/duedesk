<?php

namespace App\Models;

use App\Domain\Workspaces\Tenancy\BelongsToWorkspace;
use Database\Factories\DemoTicketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Practice model for learn/tenancy only. Phase 4: made tenant-safe by the BelongsToWorkspace trait.
 *
 * workspace_id stays fillable on purpose, to show the trait blocks a wrong workspace even then.
 *
 * @property int $id
 * @property int $workspace_id
 * @property int $number
 * @property string $subject
 * @property string $customer_email
 * @property Workspace $workspace
 */
class DemoTicket extends Model
{
    use BelongsToWorkspace;

    /** @use HasFactory<DemoTicketFactory> */
    use HasFactory;

    protected $fillable = ['workspace_id', 'number', 'subject', 'customer_email'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
        ];
    }
}
