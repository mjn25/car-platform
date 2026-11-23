<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B §4.3: one-time codes. Only the HMAC of (phone|code) with OTP_PEPPER is
 * stored — never the plaintext code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_codes', function (Blueprint $table): void {
            $table->id();
            $table->char('phone', 11)->index();
            $table->char('code_hash', 64);
            $table->dateTime('expires_at', 6);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('consumed_at', 6)->nullable();
            $table->dateTime('invalidated_at', 6)->nullable(); // set when a newer code is sent
            $table->string('ip', 45);
            $table->dateTime('created_at', 6);

            $table->index(['phone', 'created_at']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');
    }
};
