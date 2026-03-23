<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cell_controls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cell_id')
                ->constrained('cells')
                ->cascadeOnDelete()
                ->unique();
            $table->foreignId('controlling_faction_id')
                ->nullable()
                ->constrained('factions')
                ->nullOnDelete();
            $table->integer('control_value')->default(0);
            $table->timestamp('last_action_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cell_controls');
    }
};

