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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();

            $table->enum('event_type', [
                'smooth_accel', 'moderate_accel', 'aggressive_accel',
                'hard_brake', 'severe_brake',
                'sudden_direction_change', 'zigzag',
            ]);

            $table->unsignedInteger('elapsed_ms');
            $table->decimal('severity', 8, 4)->nullable(); // raw measured value (e.g. jerk, yaw amplitude)
            $table->smallInteger('penalty_applied')->default(0); // negative value, from threshold_configs at detection time

            $table->timestamps();

            $table->index(['trip_id', 'event_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
