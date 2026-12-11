<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->index()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->foreignId('lead_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('assignment_mode', 20)->default('manual');
            $table->boolean('is_default')->default(false);
            $table->timestampTz('archived_at')->nullable();
            $table->timestampsTz();
        });

        // FR-TM-04: at most one default team per workspace, enforced by the database.
        DB::statement('CREATE UNIQUE INDEX teams_one_default_per_workspace ON teams (workspace_id) WHERE is_default');
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
