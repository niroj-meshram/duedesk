<?php

namespace App\Domain\Workspaces\Tenancy;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin Model
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope(new WorkspaceScope);

        static::creating(function (Model $model): void {
            $currentWorkspace = app(CurrentWorkspace::class);

            if ($model->getAttribute('workspace_id') === null) {
                $model->setAttribute('workspace_id', $currentWorkspace->id());

                return;
            }

            if ($currentWorkspace->has() && $model->getAttribute('workspace_id') !== $currentWorkspace->id()) {
                throw WorkspaceMismatch::onCreate($model);
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('workspace_id')) {
                throw WorkspaceMismatch::onMove($model);
            }
        });
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
