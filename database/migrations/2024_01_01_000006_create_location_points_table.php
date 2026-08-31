<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();

            $table->unsignedInteger('elapsed_ms');
            $table->timestamp('recorded_at');

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_kmh', 6, 2)->nullable();
            $table->decimal('bearing', 5, 1)->nullable();
            $table->decimal('accuracy_m', 6, 2)->nullable();

            $table->index(['trip_id', 'elapsed_ms']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_points');
    }
};
