<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B §4.4: terms acceptance table — append-only.
 * Writing (recording an acceptance) is done in slice S2 of module B;
 * reading (the "what is required" logic, A §6.3) is needed by TermsService
 * in this slice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terms_acceptances', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->unsignedBigInteger('terms_document_id');
            $table->foreign('terms_document_id')->references('id')->on('terms_documents');
            $table->string('type', 16); // copy for readability
            $table->string('version', 16); // copy for readability
            $table->char('body_sha256', 64); // hash of the exact text the user saw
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
