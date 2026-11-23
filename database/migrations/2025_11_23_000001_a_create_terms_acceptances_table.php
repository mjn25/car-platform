<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B §۴.۴: جدول پذیرش شرایط — فقط‌افزودنی.
 * نوشتن (ثبت پذیرش) در اسلایس S2 بخش B انجام می‌شود؛
 * خواندن (منطق «چه چیزی لازم است») از A §۶.۳ در TermsService این اسلایس لازم است.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terms_acceptances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->unsignedBigInteger('terms_document_id');
            $table->foreign('terms_document_id')->references('id')->on('terms_documents');
            $table->string('type', 16); // کپی برای خوانایی
            $table->string('version', 16); // کپی برای خوانایی
            $table->char('body_sha256', 64); // هش دقیق متنی که کاربر دید
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('accepted_at', 6);

            $table->unique(['user_id', 'terms_document_id']);
            $table->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms_acceptances');
    }
};
