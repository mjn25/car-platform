<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E §۳: minimal catalog tables — the CONTRACT module E consumes. Module D
 * (docs/flows/D-catalog.md does not exist yet) will own and extend them;
 * until then E reads them via the query builder only (no models), so D is
 * free to take over. Fields are exactly the ones E §۳ lists — nothing more.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table): void {
            $table->id();
            $table->string('name_fa', 120);
            $table->string('name_en', 120);
            $table->string('slug', 120)->unique();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('car_models', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('brand_id')->index();
            $table->string('name_fa', 120);
            $table->string('slug', 120);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('year_from')->nullable(); // optional per E §۳
            $table->unsignedSmallInteger('year_to')->nullable();
            $table->unique(['brand_id', 'slug']);
        });

        Schema::create('trims', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('model_id')->index();
            $table->string('name_fa', 120);
            $table->string('slug', 120)->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('province_id')->index();
            $table->string('name_fa', 120);
            $table->string('slug', 120)->unique();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('colors', function (Blueprint $table): void {
            $table->id();
            $table->string('name_fa', 60);
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('colors');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('trims');
        Schema::dropIfExists('car_models');
        Schema::dropIfExists('brands');
    }
};
