<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gyroscope_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();

            $table->unsignedInteger('elapsed_ms');

            $table->decimal('yaw', 8, 4);
            $table->decimal('pitch', 8, 4);
            $table->decimal('roll', 8, 4);

            // flags samples captured during the trip-start calibration window (see proposal §6.4)
            $table->boolean('is_calibration_ref')->default(false);

            $table->index(['trip_id', 'elapsed_ms']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gyroscope_readings');
    }
};
