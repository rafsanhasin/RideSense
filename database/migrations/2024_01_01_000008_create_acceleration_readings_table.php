<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acceleration_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();

            $table->unsignedInteger('elapsed_ms');

            // calibrated, vehicle-frame values (forward / lateral / vertical) — see proposal §6.4
            $table->decimal('accel_x', 8, 4);
            $table->decimal('accel_y', 8, 4);
            $table->decimal('accel_z', 8, 4);
            $table->decimal('magnitude', 8, 4)->nullable();

            $table->index(['trip_id', 'elapsed_ms']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acceleration_readings');
    }
};
