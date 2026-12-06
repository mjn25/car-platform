<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C §۵.۴: the review claim — a SOFT 10-minute lock per ad (unique ad_id).
 * The claimant may re-enter and act; a claim by another admin blocks the
 * actions (C-T19); expiry and the decision free the ad again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_claims', function (Blueprint $table): void {
            $table->unsignedBigInteger('ad_id')->primary();
            $table->unsignedBigInteger('admin_id')->index();
            $table->dateTime('claimed_at', 6);
            $table->dateTime('expires_at', 6)->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_claims');
    }
};
