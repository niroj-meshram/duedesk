<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('timezone')->default('UTC');
            $table->string('sender_name')->nullable();
            $table->string('reply_to')->nullable();
            $table->unsignedBigInteger('next_ticket_number')->default(1001);
            $table->text('slack_webhook_url')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspaces');
    }
};
