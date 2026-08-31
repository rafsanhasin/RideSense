<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rider_id')->constrained('users')->cascadeOnDelete();

            $table->decimal('start_lat', 10, 7);
            $table->decimal('start_lng', 10, 7);
            $table->decimal('dest_lat', 10, 7)->nullable();
            $table->decimal('dest_lng', 10, 7)->nullable();
            $table->string('start_address')->nullable();
            $table->string('dest_address')->nullable();

            $table->decimal('trip_length_km', 8, 3)->nullable();
            $table->decimal('avg_speed_kmh', 6, 2)->nullable();
            $table->decimal('max_speed_kmh', 6, 2)->nullable();
            $table->unsignedTinyInteger('overall_score')->nullable();

            $table->enum('status', ['in_progress', 'completed', 'discarded'])->default('in_progress');

            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['rider_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
