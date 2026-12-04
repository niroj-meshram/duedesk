<?php

namespace App\Models;

use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'timezone',
        'sender_name',
        'reply_to',
    ];

    protected function casts(): array
    {
        return [
            'next_ticket_number' => 'integer',
            'slack_webhook_url' => 'encrypted',
            'is_demo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return Attribute<non-falsy-string, never>
     */
    protected function inboundAddress(): Attribute
    {
        return Attribute::get(
            fn () => $this->slug.'@'.config('duedesk.inbound_domain')
        );
    }
}
