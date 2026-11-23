<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B §6.B7 [assumption]: a SECOND, user-friendly reason column. The internal
 * admin reason stays in status_reason; status_reason_public is what the user
 * sees at their next login attempt (B-T23/C §10.3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('status_reason_public', 500)->nullable()->after('status_reason');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('status_reason_public');
        });
    }
};
