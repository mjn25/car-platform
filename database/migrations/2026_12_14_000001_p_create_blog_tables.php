<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C section 5.10 / module P (blog): posts + post_categories + post_revisions.
 * - the public columns follow the doc exactly: seo_title(70),
 *   seo_description(160), canonical_url nullable, alt_text for the cover,
 *   status draft|scheduled|published|archived, scheduled_at for the
 *   blog:publish-scheduled command, soft deletes for the restorable delete.
 * - body_html is the SANITIZED render stored at save time (US-C-27: script
 *   tags and javascript: links never survive).
 * - author_admin_id keeps a plain index (no cross-module FK, same style as
 *   ads.user_id); the referential check lives in the service layer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 190)->unique();
            $table->string('excerpt', 300)->nullable();
            $table->longText('body_markdown');
            $table->longText('body_html');
            $table->string('featured_image_path', 500)->nullable();
            $table->string('alt_text', 300)->nullable();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('status', 16)->default('draft')->index(); // draft|scheduled|published|archived
            $table->dateTime('scheduled_at', 6)->nullable();
            $table->dateTime('published_at', 6)->nullable();
            $table->unsignedBigInteger('author_admin_id')->index();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 160)->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->boolean('allow_comments')->default(true);
            $table->unsignedInteger('row_version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('post_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('post_id')->index();
            $table->json('snapshot');
            $table->unsignedBigInteger('changed_by_admin_id')->nullable();
            $table->dateTime('created_at', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_revisions');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('post_categories');
    }
};
