<?php

namespace Tests\Fixtures;

use App\Domain\Workspaces\Tenancy\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ScopedNote extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['body', 'user_id'];

    public static function createTable(): void
    {
        Schema::create('scoped_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('body');
            $table->timestampsTz();
        });
    }
}
