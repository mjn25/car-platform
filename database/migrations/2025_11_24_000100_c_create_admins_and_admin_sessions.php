<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C §5.1/§5.2: admin accounts and their SEPARATE session store.
 *
 * - two_factor_secret is stored encrypted (Laravel encrypted cast);
 *   recovery codes are stored as sha256 hashes (one-time, C-T10).
 * - two_factor_confirmed_at gates every access: until it is set the admin
 *   may only reach the 2FA enrollment pages (C §6.2.5, C-T01).
 * - admin_sessions is a separate table with its own cookie (admin_session);
 *   sessions.user_id belongs to end users (C §5.2, C-T03). reauth_at holds
 *   the last successful re-authentication (C §6.4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('email', 190)->unique();
            $table->string('password'); // bcrypt
            $table->boolean('must_change_password')->default(false);
            $table->text('two_factor_secret')->nullable();
            $table->dateTime('two_factor_confirmed_at', 6)->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->string('status', 16)->default('active'); // active|disabled
            $table->dateTime('last_login_at', 6)->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->unsignedBigInteger('created_by_admin_id')->nullable();
            $table->timestamps(6);
            $table->softDeletes();
        });

        Schema::create('admin_sessions', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->unsignedBigInteger('admin_id')->index();
            $table->string('ip', 45)->nullable();
            $table->dateTime('last_activity', 6);
            $table->dateTime('reauth_at', 6)->nullable();
            $table->dateTime('created_at', 6);

            $table->foreign('admin_id')->references('id')->on('admins')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_sessions');
        Schema::dropIfExists('admins');
    }
};
