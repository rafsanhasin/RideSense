<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            // Step 1 — signup
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->string('password');

            // Step 2 — forced profile completion
            $table->string('phone', 20)->unique()->nullable();
            $table->string('motorcycle_model', 100)->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('profile_photo_url')->nullable();
            $table->boolean('profile_completed')->default(false);
            $table->timestamp('profile_completed_at')->nullable();

            // Roles & app state
            $table->enum('role', ['rider', 'admin'])->default('rider');
            $table->boolean('location_sharing_enabled')->default(false);
            $table->unsignedInteger('total_trips')->default(0);
            $table->decimal('global_rating', 5, 2)->nullable();

            // Laravel defaults
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
