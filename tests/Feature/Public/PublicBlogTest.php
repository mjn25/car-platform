<?php

namespace Tests\Feature\Public;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\Totp;
use App\Modules\Blog\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Module P — the public blog pages (US-C-27 public surface). Only PUBLISHED
 * posts exist; the deleted one answers a permanent 410, every other state a
 * temporary 404 (the E-T59 rule of the ads surface); the head carries the
 * SEO meta and the Article JSON-LD; the sitemap lists the published posts.
 */
final class PublicBlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 08:00:00');
    }

    private function makeOwner(): Admin
    {
        $admin = Admin::create([
            'name' => 'ادمین آزمون',
            'email' => 'owner-'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'Correct!Pass2026',
            'status' => Admin::STATUS_ACTIVE,
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
        $admin->assignRole('owner');

        return $admin->fresh();
    }

    private function publishedPost(string $slug = 'used-car-guide', array $overrides = []): BlogPost
    {
        $post = BlogPost::query()->create(array_merge([
            'title' => 'راهنمای خرید خودرو دست دوم',
            'slug' => $slug,
            'excerpt' => 'چیزهایی که باید بدانید',
            'body_markdown' => "## مقدمه\n\nمتن مقاله.",
            'body_html' => '<h2>مقدمه</h2><p>متن مقاله.</p>',
            'status' => BlogPost::STATUS_PUBLISHED,
            'published_at' => now('UTC'),
            'author_admin_id' => (int) $this->makeOwner()->id,
        ], $overrides));
        $post->refresh();

        return $post;
    }

    /** P-T01: the index lists only the published posts. */
    #[Test]
    public function p_t01_the_index_lists_only_published_posts(): void
    {
        $published = $this->publishedPost();
        BlogPost::query()->create([
            'title' => 'پیش‌نویس مخفی', 'slug' => 'hidden-draft',
            'body_markdown' => 'x', 'body_html' => 'x',
            'status' => BlogPost::STATUS_DRAFT,
            'author_admin_id' => 1,
        ]);

        $page = $this->get('/blog')->assertOk();
        $html = (string) $page->getContent();
        $this->assertStringContainsString('راهنمای خرید خودرو دست دوم', $html);
        $this->assertStringNotContainsString('hidden-draft', $html);

        // the navbar joins the blog with the home and the account
        $this->assertStringContainsString(route('blog.show', ['slug' => $published->slug]), $html);
    }

    /** P-T02: the show page carries the SEO head and the sanitized body. */
    #[Test]
    public function p_t02_the_show_page_carries_the_full_seo_head(): void
    {
        $post = $this->publishedPost('seo-post', [
            'seo_title' => 'عنوان سئوی مقاله',
            'seo_description' => 'توضیح سئوی مقاله',
        ]);

        $html = (string) $this->get('/blog/seo-post')->assertOk()->getContent();
        $this->assertStringContainsString('<title>عنوان سئوی مقاله</title>', $html);
        $this->assertStringContainsString('name="description" content="توضیح سئوی مقاله"', $html);
        $this->assertStringContainsString('rel="canonical"', $html);
        $this->assertStringContainsString('property="og:type" content="article"', $html);
        $this->assertStringContainsString('application/ld+json', $html);
        $this->assertStringContainsString('<h2>مقدمه</h2>', $html);
    }

    /** P-T03: draft/scheduled/archived are a TEMPORARY 404 — never 410. */
    #[Test]
    public function p_t03_non_published_states_answer_a_temporary_404(): void
    {
        $owner = (int) $this->makeOwner()->id;
        BlogPost::query()->create([
            'title' => 'زمان‌بندی‌شده', 'slug' => 'planned-post',
            'body_markdown' => 'x', 'body_html' => 'x',
            'status' => BlogPost::STATUS_SCHEDULED,
            'scheduled_at' => now('UTC')->addDay(),
            'author_admin_id' => $owner,
        ]);
        BlogPost::query()->create([
            'title' => 'بایگانی', 'slug' => 'archived-post',
            'body_markdown' => 'x', 'body_html' => 'x',
            'status' => BlogPost::STATUS_ARCHIVED,
            'published_at' => now('UTC'),
            'author_admin_id' => $owner,
        ]);

        $this->get('/blog/planned-post')->assertNotFound();
        $this->get('/blog/archived-post')->assertNotFound();
    }

    /** P-T04: the soft-deleted post is a PERMANENT 410, no content leaks. */
    #[Test]
    public function p_t04_the_deleted_post_answers_410(): void
    {
        $post = $this->publishedPost('removed-post');
        $post->delete();

        $response = $this->get('/blog/removed-post');
        $response->assertStatus(410);
        $this->assertStringNotContainsString($post->title, (string) $response->getContent());
    }

    /** P-T05: the published posts ride /sitemap.xml. */
    #[Test]
    public function p_t05_the_sitemap_lists_the_published_posts(): void
    {
        $post = $this->publishedPost('in-sitemap');

        $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>'.url('/blog/in-sitemap').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/blog').'</loc>', $xml);
        $this->assertNotNull($post->published_at);
    }

    /** P-T06: a malformed slug shape is a plain 404 (no exception leak). */
    #[Test]
    public function p_t06_a_malformed_slug_answers_404(): void
    {
        $this->get('/blog/'.str_repeat('a', 250))->assertNotFound();
    }

    /** P-T07: the title falls back to the plain title without seo_title. */
    #[Test]
    public function p_t07_the_head_title_falls_back_to_the_post_title(): void
    {
        $post = $this->publishedPost('fallback-title', ['seo_title' => null]);

        $html = (string) $this->get('/blog/fallback-title')->assertOk()->getContent();
        $this->assertStringContainsString('<title>راهنمای خرید خودرو دست دوم</title>', $html);
    }
}
