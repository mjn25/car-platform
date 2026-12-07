<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** J §3.3 — the support messages an admin sends to a user (C is the writer, J the reader). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_messages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->unsignedBigInteger('ad_id')->nullable()->index();
            $table->string('subject', 190)->nullable();
            $table->text('body');
            $table->boolean('is_read')->default(false);
            $table->dateTime('read_at', 6)->nullable();
            $table->timestamps(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_messages');
    }
};
