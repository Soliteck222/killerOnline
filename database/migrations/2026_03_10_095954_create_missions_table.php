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
        Schema::create('missions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('briefing');
            $table->string('type', 50);
            $table->string('status', 30)->default('draft');
            $table->foreignId('origin_cell_id')->nullable()->constrained('cells')->nullOnDelete();
            $table->foreignId('target_cell_id')->nullable()->constrained('cells')->nullOnDelete();
            $table->foreignId('poi_id')->nullable()->constrained('points_of_interest')->nullOnDelete();
            $table->foreignId('faction_id')->nullable()->constrained('factions')->nullOnDelete();
            $table->unsignedInteger('reward_xp')->default(50);
            $table->unsignedInteger('reward_points')->default(10);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('rules')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['status', 'type']);
            $table->index('faction_id');
            $table->index(['starts_at', 'ends_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('missions');
    }
};
