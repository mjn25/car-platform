<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A §4.2: settings (overrides) + settings_history (append-only).
 * Keys are defined in the code registry (§4.3/§4.4); the database stores
 * only the override value.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('key', 100)->primary();
            $table->json('value');
            $table->unsignedBigInteger('updated_by_admin_id')->nullable();
            $table->dateTime('updated_at', 6);
        });

        Schema::create('settings_history', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->index();
            $table->json('old_value')->nullable();
            $table->json('new_value');
            $table->unsignedBigInteger('changed_by_admin_id')->nullable(); // null = seeder/system
            $table->string('reason', 500);
            $table->dateTime('changed_at', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings_history');
        Schema::dropIfExists('settings');
    }
};
