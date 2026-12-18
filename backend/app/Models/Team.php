<?php

namespace App\Models;

use App\Domain\Workspaces\Enums\AssignmentMode;
use App\Domain\Workspaces\Tenancy\BelongsToWorkspace;
use Carbon\CarbonImmutable;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property AssignmentMode $assignment_mode
 * @property bool $is_default
 * @property CarbonImmutable|null $archived_at
 */
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'name',
        'assignment_mode',
    ];

    /**
     * Mirrors the column defaults so a team that was just created reports them without a reload.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'assignment_mode' => 'manual',
        'is_default' => false,
    ];

    protected function casts(): array
    {
        return [
            'assignment_mode' => AssignmentMode::class,
            'is_default' => 'boolean',
            'archived_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_user_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('archived_at');
    }
}
