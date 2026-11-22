<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A §۵.۱: audit_logs + audit_chain_head + audit_chain_checkpoints.
 * جدول legal_holds: پیش‌نویس قرارداد بخش L (سند L هنوز نوشته نشده) —
 * audit:prune برای پاس (hold) به آن نیاز دارد (A-T12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->dateTime('occurred_at', 6); // UTC
            $table->char('request_id', 26)->nullable();
            $table->string('event_type', 64);
            $table->string('actor_type', 16);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('subject_type', 32)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('meta')->nullable();
            $table->char('prev_hash', 64);
            $table->char('row_hash', 64);
            // شناسه یکتای رویداد فقط برای ورود مجدد از audit_fallback (ایدمپوتنسی audit:replay)
            $table->uuid('uid')->nullable()->unique();

            $table->index(['subject_type', 'subject_id', 'occurred_at']);
            $table->index(['actor_type', 'actor_id', 'occurred_at']);
            $table->index(['event_type', 'occurred_at']);
            $table->index('occurred_at');
        });

        Schema::create('audit_chain_head', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('last_id')->default(0);
            $table->char('last_hash', 64);
            $table->dateTime('updated_at', 6)->nullable();
        });

        Schema::create('audit_chain_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('last_pruned_id')->default(0);
            $table->char('last_pruned_hash', 64);
            $table->dateTime('pruned_at', 6);
        });

        Schema::create('legal_holds', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 32);
            $table->unsignedBigInteger('subject_id');
            $table->string('reason', 500);
            $table->dateTime('created_at', 6);

            $table->index(['subject_type', 'subject_id']);
        });

        // ردیف سر زنجیره: genesis = 64 صفر
        DB::table('audit_chain_head')->insert([
            'id' => 1,
            'last_id' => 0,
            'last_hash' => str_repeat('0', 64),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_holds');
        Schema::dropIfExists('audit_chain_checkpoints');
        Schema::dropIfExists('audit_chain_head');
        Schema::dropIfExists('audit_logs');
    }
};
