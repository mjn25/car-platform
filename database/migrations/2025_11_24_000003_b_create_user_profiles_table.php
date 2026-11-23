<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B §4.2: business profile of a user (one-to-one).
 *
 * - Only business accounts (showroom/dealership/broker) get a row; personal
 *   accounts keep just name/city on users [assumption].
 * - registered_date stays a raw string: the office inputs a Jalali date;
 *   Gregorian normalization arrives with module D [assumption].
 * - city_id is a plain column until module D defines cities (FK then).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('name_en', 150)->nullable();
            $table->unsignedBigInteger('city_id')->nullable()->index();
            $table->string('address', 500)->nullable();
            $table->string('postal_code', 16)->nullable();
            $table->string('registered_date', 20)->nullable();
            $table->string('registration_number', 50)->nullable();
            $table->string('national_id', 20)->nullable();
            $table->string('economic_code', 20)->nullable();
            $table->string('landline', 20)->nullable();
            $table->timestamps(6);

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
