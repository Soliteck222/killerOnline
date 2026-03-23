<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intel_alerts', function (Blueprint $table) {
            $table->id();
            $table->integer('cell_id');
            $table->integer('triggering_user_id');
            $table->integer('triggering_faction_id');
            $table->integer('target_faction_id');
            $table->string('alert_type');
            $table->text('description');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('resolved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intel_alerts');
    }
};

