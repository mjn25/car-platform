<?php

namespace Tests\Feature\Blog;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Blog\Models\BlogPost;
use App\Modules\Blog\Support\PostService;
use App\Modules\Core\Support\Audit\AuditQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * US-C-27 (C section 10.6) — the blog management. The C-T60..T64 contract:
 * the sanitized Markdown, the blog.publish gate on publish/delete, the
 * scheduled publishing command (idempotent), the restorable soft delete
 * behind a public 410, and the mandatory alt text of the cover. The SEO
 * fields (title/description/canonical/slug) are part of the same slice.
 */
final class BlogAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 08:00:00');
        Storage::fake('public_media');
    }

    // ---- helpers ------------------------------------------------------------

    private function makeAdminWithRole(string $roleName): Admin
    {
        $admin = Admin::create([
            'name' => 'ادمین آزمون',
            'email' => $roleName.'-'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'Correct!Pass2026',
            'status' => Admin::STATUS_ACTIVE,
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
        $admin->assignRole($roleName);

        return $admin->fresh();
    }

    private function loginSession(Admin $admin): string
    {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));
        $code = Totp::atTime((string) $admin->fresh()->two_factor_secret, time());
        $done = $this->post('/admin/two-factor/challenge', ['code' => $code])
            ->assertRedirect(route('admin.home'));

        $cookie = (string) ($done->getCookie(AdminAuth::COOKIE)?->getValue() ?? '');
        $this->assertNotSame('', $cookie);

        return $cookie;
    }

    /** @param array<string, mixed> $overrides */
    private function postPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'راهنمای خرید خودرو دست دوم',
            'excerpt' => 'چیزهایی که پیش از خرید باید بدانید',
            'body_markdown' => "## مقدمه\n\nاین یک متن آزمایشی است با کافی نویسه.",
            'intent' => 'draft',
            'allow_comments' => '1',
        ], $overrides);
    }

    private function createPost(string $session, array $overrides = []): BlogPost
    {
        $response = $this->withCookie(AdminAuth::COOKIE, $session)
            ->post('/admin/blog', $this->postPayload($overrides));
        $response->assertRedirect()->assertSessionHasNoErrors();

        return BlogPost::query()->latest('id')->firstOrFail();
    }

    // ---- the tests ----------------------------------------------------------

    /** C-T60: the stored render strips raw HTML and unsafe links. */
    #[Test]
    public function c_t60_the_markdown_is_sanitized_before_it_is_stored(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $session = $this->loginSession($owner);

        $post = $this->createPost($session, [
            'body_markdown' => "<script>alert(1)</script>\n\n[کلیک](javascript:alert(2))\n\n**بولد** و [لینک](https://example.com)",
        ]);

        $html = (string) $post->body_html;
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('alert(1)', $html); // the raw block is stripped whole
        $this->assertStringContainsString('<strong>بولد</strong>', $html);
        $this->assertStringContainsString('href="https://example.com"', $html);
    }

    /** C-T60b: the public show page never echoes the authored markdown. */
    #[Test]
    public function c_t60b_the_public_page_renders_only_the_sanitized_html(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $session = $this->loginSession($owner);

        $post = $this->createPost($session, [
            'body_markdown' => "## سلام\n\n<script>alert(9)</script>",
        ]);
        app(PostService::class)->publish((int) $owner->id, $post);

        $page = $this->get('/blog/'.$post->slug)->assertOk();
        $this->assertStringNotContainsString('alert(9)', (string) $page->getContent());
    }

    /** C-T61: an author without blog.publish cannot publish or delete. */
    #[Test]
    public function c_t61_a_blogger_cannot_publish_or_delete(): void
    {
        $blogger = $this->makeAdminWithRole('blogger');
        $session = $this->loginSession($blogger);

        $post = $this->createPost($session);
        $this->assertSame(BlogPost::STATUS_DRAFT, $post->status);

        // publish is 403
        $this->withCookie(AdminAuth::COOKIE, $session)
            ->post('/admin/blog/'.$post->id.'/publish')
            ->assertForbidden();
        $this->assertSame(BlogPost::STATUS_DRAFT, $post->fresh()->status);

        // the publish intent on the edit form is 403 too
        $this->withCookie(AdminAuth::COOKIE, $session)
            ->put('/admin/blog/'.$post->id, $this->postPayload(['intent' => 'publish', 'row_version' => $post->row_version]))
            ->assertForbidden();
        $this->assertSame(BlogPost::STATUS_DRAFT, $post->fresh()->status);

        // delete is 403
        $this->withCookie(AdminAuth::COOKIE, $session)
            ->delete('/admin/blog/'.$post->id)
            ->assertForbidden();
        $this->assertNull($post->fresh()->deleted_at);
    }

    /** C-T61b: the owner publishes; the blogger role still sees the pages. */
    #[Test]
    public function c_t61b_the_owner_publishes_and_the_blogger_sees_the_list(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $ownerSession = $this->loginSession($owner);
        $post = $this->createPost($ownerSession);

        $this->withCookie(AdminAuth::COOKIE, $ownerSession)
            ->post('/admin/blog/'.$post->id.'/publish')
            ->assertRedirect()
            ->assertSessionHas('status');

        $post->refresh();
        $this->assertSame(BlogPost::STATUS_PUBLISHED, $post->status);
        $this->assertNotNull($post->published_at);
        $this->assertTrue(AuditQuery::countByEvents(['post.published']) === 1);

        $blogger = $this->makeAdminWithRole('blogger');
        $this->withCookie(AdminAuth::COOKIE, $this->loginSession($blogger))
            ->get('/admin/blog')->assertOk()->assertSee($post->title, false);
    }

    /** C-T62: blog:publish-scheduled publishes only the due posts, twice is a no-op. */
    #[Test]
    public function c_t62_scheduled_posts_publish_through_the_command(): void
    {
        Carbon::setTestNow('2026-12-14 07:00:00');
        $owner = $this->makeAdminWithRole('owner');
        $session = $this->loginSession($owner);

        $due = $this->createPost($session, [
            'intent' => 'schedule',
            'scheduled_at' => '2026-12-14 07:30',
        ]);
        $future = $this->createPost($session, [
            'intent' => 'schedule',
            'scheduled_at' => '2026-12-14 09:30',
        ]);

        // the clock moves past the first schedule — the command publishes it
        Carbon::setTestNow('2026-12-14 07:40:00');
        $this->artisan('blog:publish-scheduled')->assertExitCode(0);

        $due->refresh();
        $future->refresh();
        $this->assertSame(BlogPost::STATUS_PUBLISHED, $due->status);
        $this->assertSame('2026-12-14 07:30', $due->published_at->format('Y-m-d H:i'));
        $this->assertSame(BlogPost::STATUS_SCHEDULED, $future->status);

        // the second run changes nothing (idempotent)
        $this->artisan('blog:publish-scheduled')->assertExitCode(0);
        $this->assertSame(1, (int) DB::table('posts')->where('status', 'published')->count());
    }

    /** C-T63: a deleted post is not public (410) and is restorable. */
    #[Test]
    public function c_t63_a_deleted_post_answers_410_and_restores(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $session = $this->loginSession($owner);
        $post = $this->createPost($session);
        app(PostService::class)->publish((int) $owner->id, $post);

        $this->get('/blog/'.$post->slug)->assertOk();

        $this->withCookie(AdminAuth::COOKIE, $session)
            ->delete('/admin/blog/'.$post->id)->assertRedirect();

        // permanent 410 with no article content
        $gone = $this->get('/blog/'.$post->slug);
        $gone->assertStatus(410);
        $this->assertStringNotContainsString($post->title, (string) $gone->getContent());
        $this->assertStringContainsString('noindex', strtolower((string) $gone->headers->get('X-Robots-Tag', '')));

        // restore: the public URL works again
        $this->withCookie(AdminAuth::COOKIE, $session)
            ->post('/admin/blog/'.$post->id.'/restore')->assertRedirect();
        $this->get('/blog/'.$post->slug)->assertOk()->assertSee($post->title, false);
    }

    /** C-T64: a cover without alt text is refused at save and publish. */
    #[Test]
    public function c_t64_a_cover_without_alt_text_is_refused(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $session = $this->loginSession($owner);
        $post = $this->createPost($session);

        $file = UploadedFile::fake()->image('cover.jpg', 900, 600);
        $this->withCookie(AdminAuth::COOKIE, $session)
            ->put('/admin/blog/'.$post->id, $this->postPayload([
                'intent' => 'publish',
                'row_version' => $post->row_version,
                'featured_image' => $file,
                'alt_text' => '',
            ]))
            ->assertRedirect()
            ->assertSessionHas('error');

        $post->refresh();
        $this->assertNotSame(BlogPost::STATUS_PUBLISHED, $post->status);
    }

    /** C-T64b: a cover WITH alt text uploads through the safe pipeline. */
    #[Test]
    public function c_t64b_a_cover_with_alt_text_is_stored_and_served(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $session = $this->loginSession($owner);

        $response = $this->withCookie(AdminAuth::COOKIE, $session)
            ->post('/admin/blog', $this->postPayload([
                'intent' => 'draft',
                'featured_image' => UploadedFile::fake()->image('cover.jpg', 900, 600),
                'alt_text' => 'نمای خودرو از روبرو',
            ]));

        // GD processes the real bytes in this sandbox; the row must carry a path
        $post = BlogPost::query()->latest('id')->first();
        $this->assertNotNull($post);
        $this->assertStringStartsWith('blog/', (string) $post->featured_image_path);
        $this->assertSame('نمای خودرو از روبرو', $post->alt_text);
        $response->assertRedirect();

        // cover + missing alt on a LATER save is refused
        $this->withCookie(AdminAuth::COOKIE, $session)
            ->put('/admin/blog/'.$post->id, $this->postPayload([
                'row_version' => $post->row_version,
                'alt_text' => '',
            ]))
            ->assertRedirect()->assertSessionHas('error');
    }

    /** C-T64c: the SEO fields land in the row and the public page head. */
    #[Test]
    public function c_t64c_the_seo_fields_drive_the_public_head(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $session = $this->loginSession($owner);

        $post = $this->createPost($session, [
            'seo_title' => 'خرید خودرو دست دوم | راهنمای کامل',
            'seo_description' => 'چک‌لیست کامل بازدید خودرو دست دوم قبل از معامله.',
            'canonical_url' => 'https://example.com/guide/used-car',
        ]);
        app(PostService::class)->publish((int) $owner->id, $post);

        $page = $this->get('/blog/'.$post->slug)->assertOk();
        $html = (string) $page->getContent();
        $this->assertStringContainsString('<title>خرید خودرو دست دوم | راهنمای کامل</title>', $html);
        $this->assertStringContainsString('name="description" content="چک‌لیست کامل بازدید خودرو دست دوم قبل از معامله."', $html);
        $this->assertStringContainsString('rel="canonical" href="https://example.com/guide/used-car"', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('application/ld+json', $html);
    }

    /** C-T64d: the slug is editable until published, then frozen. */
    #[Test]
    public function c_t64d_the_published_slug_is_frozen(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $session = $this->loginSession($owner);
        $post = $this->createPost($session, ['slug' => 'my-draft-slug']);
        $this->assertSame('my-draft-slug', $post->slug);

        // draft: editable
        $this->withCookie(AdminAuth::COOKIE, $session)
            ->put('/admin/blog/'.$post->id, $this->postPayload([
                'slug' => 'renamed-draft',
                'row_version' => $post->row_version,
            ]))
            ->assertRedirect();
        $this->assertSame('renamed-draft', $post->fresh()->slug);

        // published: frozen with a friendly error
        $fresh = $post->fresh();
        app(PostService::class)->publish((int) $owner->id, $fresh);
        $this->withCookie(AdminAuth::COOKIE, $session)
            ->put('/admin/blog/'.$fresh->id, $this->postPayload([
                'slug' => 'renamed-again',
                'row_version' => $fresh->row_version,
            ]))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('renamed-draft', $fresh->fresh()->slug);
    }

    /** C-T64e: a concurrent edit is refused through row_version. */
    #[Test]
    public function c_t64e_a_stale_row_version_is_refused(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $session = $this->loginSession($owner);
        $post = $this->createPost($session);

        $this->withCookie(AdminAuth::COOKIE, $session)
            ->put('/admin/blog/'.$post->id, $this->postPayload([
                'row_version' => (int) $post->row_version + 5,
            ]))
            ->assertRedirect()->assertSessionHas('error');
    }

    /** C-T64f: a real content change writes a revision snapshot. */
    #[Test]
    public function c_t64f_a_content_change_writes_a_revision(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $session = $this->loginSession($owner);
        $post = $this->createPost($session);
        $originalBody = $post->body_markdown;
        $updatedBody = $originalBody."\n\nیک بند تازه.";

        $this->withCookie(AdminAuth::COOKIE, $session)
            ->put('/admin/blog/'.$post->id, $this->postPayload([
                'body_markdown' => $updatedBody,
                'row_version' => $post->row_version,
            ]))
            ->assertRedirect();

        $this->assertSame(1, (int) DB::table('post_revisions')->where('post_id', $post->id)->count());
        $snapshot = (array) json_decode((string) DB::table('post_revisions')->where('post_id', $post->id)->value('snapshot'), true);
        $this->assertSame($originalBody, (string) $snapshot['body_markdown']);

        // a no-change save writes no revision
        $fresh = $post->fresh();
        $this->withCookie(AdminAuth::COOKIE, $session)
            ->put('/admin/blog/'.$fresh->id, $this->postPayload([
                'body_markdown' => $updatedBody,
                'row_version' => $fresh->row_version,
            ]))
            ->assertRedirect();
        $this->assertSame(1, (int) DB::table('post_revisions')->where('post_id', $post->id)->count());
    }

    /** C-T64g: the permission gates of the surfaces (support 403, observer view-only). */
    #[Test]
    public function c_t64g_the_admin_surfaces_are_permission_gated(): void
    {
        $support = $this->makeAdminWithRole('support');
        $supportSession = $this->loginSession($support);
        $this->withCookie(AdminAuth::COOKIE, $supportSession)->get('/admin/blog')->assertForbidden();

        $observer = $this->makeAdminWithRole('observer');
        $observerSession = $this->loginSession($observer);
        $this->withCookie(AdminAuth::COOKIE, $observerSession)->get('/admin/blog')->assertOk();
        $this->withCookie(AdminAuth::COOKIE, $observerSession)->get('/admin/blog/create')->assertForbidden();

        $owner = $this->makeAdminWithRole('owner');
        $this->withCookie(AdminAuth::COOKIE, $this->loginSession($owner))
            ->get('/admin/blog')->assertOk()->assertSee(__('blog.panel.list_title'), false);
    }

    /** C-T64h: the categories management (create + toggle) is blog.write. */
    #[Test]
    public function c_t64h_the_categories_are_managed_in_the_panel(): void
    {
        $blogger = $this->makeAdminWithRole('blogger');
        $session = $this->loginSession($blogger);

        $this->withCookie(AdminAuth::COOKIE, $session)
            ->post('/admin/blog/categories', ['name' => 'بازدید پیش از خرید', 'description' => 'چک‌لیست‌ها'])
            ->assertRedirect()->assertSessionHas('status');

        $categoryId = (int) DB::table('post_categories')->where('name', 'بازدید پیش از خرید')->value('id');
        $this->assertNotSame(0, $categoryId);

        $this->withCookie(AdminAuth::COOKIE, $session)
            ->post('/admin/blog/categories/'.$categoryId.'/toggle')->assertRedirect();
        $this->assertSame(0, (int) DB::table('post_categories')->where('id', $categoryId)->value('is_active'));

        // a post in that category keeps the reference
        $post = $this->createPost($session, ['category_id' => $categoryId, 'intent' => 'draft']);
        $this->assertSame($categoryId, (int) $post->category_id);
    }

    /** C-T64i: the panel menu links the blog for blog.view holders. */
    #[Test]
    public function c_t64i_the_dashboard_menu_links_the_blog(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $this->withCookie(AdminAuth::COOKIE, $this->loginSession($owner))
            ->get('/admin')->assertOk()
            ->assertSee(route('admin.blog'), false);
    }
}
