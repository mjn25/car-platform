<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * B §4.1: identity columns of `users`.
 *
 * - `phone` is unique across ALL rows including soft-deleted ones (plain
 *   unique) — a deleted user's number stays reserved until final purge
 *   (B §4.1, legal/assumption).
 * - email/password become nullable: identity is phone+OTP only; neither is
 *   collected or used (B §1/§9) [assumption for legacy rows].
 * - city_id stays a plain column until module D defines its table (FK then).
 *
 * Column/index changes and column-type changes run in separate Schema::table
 * steps: on MySQL the ->change() rebuild path skips new indexes defined in
 * the same blueprint (observed on 8.0), so mixing them would silently leave
 * the unique constraint on `phone` missing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->char('public_id', 26)->nullable()->unique()->after('id');
            $table->char('phone', 11)->nullable()->unique()->after('name');
            $table->dateTime('phone_verified_at', 6)->nullable()->after('phone');
            $table->string('type', 16)->default('personal')->after('phone_verified_at');
            $table->string('status', 16)->default('active')->after('type');
            $table->string('status_reason', 500)->nullable()->after('status');
            $table->dateTime('status_changed_at', 6)->nullable()->after('status_reason');
            $table->unsignedBigInteger('city_id')->nullable()->index()->after('status_changed_at');
            $table->string('verification_status', 16)->default('none')->after('city_id');
            $table->dateTime('last_login_at', 6)->nullable()->after('verification_status');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->softDeletes()->after('updated_at');

            $table->index(['type', 'status']);
            $table->index('verification_status');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            // B §4.1: name is string(80), nullable
            $table->string('name', 80)->nullable()->change();
        });
    }

    public function down(): void
    {
        // email/password must be backfilled before the NOT NULL change
        DB::table('users')->whereNull('email')->update(['email' => DB::raw("CONCAT('legacy-', id, '@invalid.local')")]);
        DB::table('users')->whereNull('password')->update(['password' => '-']);
        DB::table('users')->whereNull('name')->update(['name' => '-']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
            $table->string('name')->nullable(false)->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['type', 'status']);
            $table->dropIndex(['verification_status']);
        });

        Schema::table('users', function (Blueprint $table): void {
            // unique indexes on dropped columns go with them (MySQL + sqlite)
            $table->dropColumn([
                'public_id', 'phone', 'phone_verified_at', 'type', 'status', 'status_reason',
                'status_changed_at', 'city_id', 'verification_status', 'last_login_at',
                'last_login_ip', 'deleted_at',
            ]);
        });
    }
};
