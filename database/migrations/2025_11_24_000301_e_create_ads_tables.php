<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E §۴: ads + ad_images + ad_status_history + ad_revisions + ad_bumps.
 * - ad_status_history is APPEND-ONLY and has NO FK/cascade, so it survives
 *   the 24-month purge (E §۱۱.۳).
 * - catalog columns (brand/model/trim/city/color) keep plain indexes only;
 *   module D owns those tables and the referential checks are in code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ads', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('title', 160)->nullable();       // generated at first submit (E §۶.۴)
            $table->string('slug', 190)->nullable();
            // §۶.۱: a draft starts with EMPTY values — the catalog/type columns
            // are nullable until the first submit fills them (full validation)
            $table->unsignedBigInteger('brand_id')->nullable()->index();
            $table->unsignedBigInteger('model_id')->nullable()->index();
            $table->unsignedBigInteger('trim_id')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('year_calendar', 10)->nullable(); // jalali|gregorian
            $table->string('condition', 8)->nullable();      // used|zero
            $table->unsignedBigInteger('city_id')->nullable()->index();
            $table->unsignedInteger('mileage')->nullable();
            $table->unsignedBigInteger('color_id')->nullable();
            $table->string('fuel_type', 16)->nullable();
            $table->string('gearbox', 16)->nullable();
            $table->string('body_condition', 24)->nullable();
            $table->string('sale_type', 12)->nullable();     // cash|installment
            $table->string('price_type', 12)->nullable();    // fixed|negotiable|call
            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedBigInteger('down_payment')->nullable();
            $table->unsignedTinyInteger('installment_count')->nullable();
            $table->unsignedBigInteger('installment_amount')->nullable();
            $table->text('description');
            $table->char('contact_phone', 11);              // snapshot of the account phone
            $table->string('status', 20)->index();
            $table->string('reject_reason_public', 500)->nullable();
            $table->string('reject_reason_internal', 1000)->nullable();
            $table->string('rejected_by', 8)->nullable();   // admin|system
            $table->string('admin_note', 1000)->nullable();
            $table->string('review_mode', 8)->nullable();   // auto|manual (pending_review only)
            $table->dateTime('pending_since', 6)->nullable()->index();
            $table->unsignedBigInteger('created_by_admin_id')->nullable();
            $table->dateTime('first_submitted_at', 6)->nullable();
            $table->dateTime('submitted_at', 6)->nullable();
            $table->dateTime('first_published_at', 6)->nullable();
            $table->dateTime('last_activated_at', 6)->nullable();
            $table->dateTime('expires_at', 6)->nullable()->index();
            $table->dateTime('bumped_at', 6)->nullable();
            $table->dateTime('ended_at', 6)->nullable();
            $table->dateTime('retention_anchor_at', 6)->nullable()->index();
            $table->unsignedSmallInteger('renewed_count')->default(0);
            $table->unsignedInteger('row_version')->default(1);
            $table->timestamps(6);
            $table->softDeletes('deleted_at', 6);

            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'status']);
            $table->index(['brand_id', 'model_id', 'year', 'status']);
            $table->index(['status', 'last_activated_at']);
            $table->index(['user_id', 'submitted_at']);
            $table->index(['status', 'review_mode', 'pending_since']);
        });

        Schema::create('ad_images', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('ad_id')->index();
            $table->string('disk', 16);
            $table->string('path_original', 255);
            $table->string('path_medium', 255);
            $table->string('path_thumb', 255);
            $table->unsignedTinyInteger('position');        // 1 = main image
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unsignedInteger('size_bytes');
            $table->char('sha256', 64)->index();
            $table->dateTime('created_at', 6);
            $table->softDeletes('deleted_at', 6);
        });

        // append-only, no FK/cascade (survives the purge, E §۴.۳)
        Schema::create('ad_status_history', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('ad_id')->index();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('actor_type', 16);               // user|admin|system
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('rule_code', 48)->nullable();
            $table->string('reason_public', 500)->nullable();
            $table->string('reason_internal', 1000)->nullable();
            $table->dateTime('created_at', 6);
        });

        Schema::create('ad_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('ad_id')->index();
            $table->string('kind', 16);                     // edit|admin_edit|resubmit
            $table->json('snapshot');                       // fields BEFORE the change + image ids
            $table->json('changed_fields')->nullable();
            $table->string('changed_by_type', 16);
            $table->unsignedBigInteger('changed_by_id')->nullable();
            $table->dateTime('created_at', 6);
        });

        Schema::create('ad_bumps', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('ad_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->dateTime('bumped_at', 6)->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_bumps');
        Schema::dropIfExists('ad_revisions');
        Schema::dropIfExists('ad_status_history');
        Schema::dropIfExists('ad_images');
        Schema::dropIfExists('ads');
    }
};
