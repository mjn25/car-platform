<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A §6.1: terms of use and privacy — versioning, append-only publishing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terms_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 16); // terms | privacy
            $table->string('version', 16);
            $table->string('title', 200);
            $table->longText('body'); // limited Markdown (no raw HTML)
            $table->char('body_sha256', 64)->nullable(); // computed at publish time (A §6.1); drafts have no hash
            $table->string('status', 16); // draft | published | retired
            $table->boolean('requires_reacceptance')->default(false);
            $table->dateTime('published_at', 6)->nullable();
            $table->dateTime('effective_at', 6)->nullable();
            $table->unsignedBigInteger('created_by_admin_id')->nullable();
            $table->dateTime('created_at', 6);

            $table->unique(['type', 'version']);
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms_documents');
    }
};
