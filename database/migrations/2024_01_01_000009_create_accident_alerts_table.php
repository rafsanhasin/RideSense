<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accident_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->timestamp('triggered_at');
            $table->unsignedInteger('elapsed_ms');

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('trigger_reason', 100)->nullable();

            $table->enum('status', ['pending', 'confirmed', 'false_alarm', 'auto_resolved'])
                  ->default('pending');

            $table->foreignId('contacted_emergency_contact_id')
                  ->nullable()
                  ->constrained('emergency_contacts')
                  ->nullOnDelete();

            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accident_alerts');
    }
};
