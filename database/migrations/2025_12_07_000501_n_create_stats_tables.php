<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * N §4 — the per-ad stats tables. `ad_daily_stats` is one AGGREGATE row per
 * ad and Tehran day (small volume); `ad_stat_dedupe` is the temporary
 * dedupe ledger purged hourly. Both have NO FK/cascade — removal happens
 * only through AdPurger -> the AdStatsDirectory contract.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_daily_stats', function (Blueprint $table): void {
            $table->unsignedBigInteger('ad_id');
            $table->date('stat_date'); // the TEHRAN calendar day
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('phone_reveals')->default(0);
            $table->unsignedInteger('unique_views')->default(0);
            $table->unsignedInteger('unique_phone_reveals')->default(0);
            $table->dateTime('updated_at', 6)->nullable();
            $table->primary(['ad_id', 'stat_date']);
            $table->index('stat_date');
        });

        Schema::create('ad_stat_dedupe', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('ad_id');
            $table->tinyInteger('kind'); // 1=impression 2=view 3=phone_reveal
            $table->char('visitor_hash', 16); // N §4.3 — never an IP or UA
            $table->unsignedInteger('bucket'); // half-hour bucket / day number
            $table->dateTime('created_at', 6);
            $table->unique(['ad_id', 'kind', 'visitor_hash', 'bucket']);
            $table->index('created_at'); // the hourly purge
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_stat_dedupe');
        Schema::dropIfExists('ad_daily_stats');
    }
};
