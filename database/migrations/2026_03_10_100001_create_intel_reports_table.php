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
        Schema::create('intel_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cell_id')->nullable()->constrained('cells')->nullOnDelete();
            $table->foreignId('poi_id')->nullable()->constrained('points_of_interest')->nullOnDelete();

            $table->string('category', 50)->default('general');
            $table->string('title', 150);
            $table->text('body');

            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();

            $table->boolean('is_verified')->default(false);
            $table->timestamp('reported_at')->nullable();

            $table->json('attachments')->nullable();
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index(['category', 'is_verified']);
            $table->index('reported_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('intel_reports');
    }
};
