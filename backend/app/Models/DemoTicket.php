<?php

namespace App\Models;

use Database\Factories\DemoTicketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Practice model for learn/tenancy only. Deliberately NOT tenant-scoped, so it leaks.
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
    /** @use HasFactory<DemoTicketFactory> */
    use HasFactory;

    protected $fillable = ['workspace_id', 'number', 'subject', 'customer_email'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
