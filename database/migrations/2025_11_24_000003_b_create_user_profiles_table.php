<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B §4.2: business profile of a user (one-to-one).
 *
 * - Only business accounts (showroom/dealership/broker) get a row; personal
 *   accounts keep just name/city on users.
 * - business_name is required for every business row (validation enforces it);
 *   address is required only for showroom/dealership, so it stays nullable.
 * - city_id stays a plain column until module D defines cities (FK then); the
 *   existence/active check against D is pending that module [assumption].
 * - business_phone is written by module C (admin) only, never by the user.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('business_name', 120);
            $table->string('address', 300)->nullable();
            $table->unsignedBigInteger('city_id')->nullable()->index();
            $table->string('business_phone', 20)->nullable();
            $table->timestamp('updated_at', 6);

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
