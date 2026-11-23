<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C §5.5: internal admin notes — APPEND-ONLY, never shown to end users.
 * subject_type: user|ad|report|post|comment (other subjects arrive with
 * their modules).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_notes', function (Blueprint $table): void {
            $table->id();
            $table->string('subject_type', 32);
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('admin_id');
            $table->string('body', 1000);
            $table->dateTime('created_at', 6);

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notes');
    }
};
