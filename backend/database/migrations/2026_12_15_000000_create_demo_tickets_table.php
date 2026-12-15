<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Practice table for learn/tenancy only. Never merged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('subject');
            $table->string('customer_email');
            $table->timestampsTz();

            $table->unique(['workspace_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_tickets');
    }
};
