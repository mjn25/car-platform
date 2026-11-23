<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Support\TermsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * B §6/§5 (B-T27): /terms and /privacy always show the CURRENT published
 * version; raw HTML in bodies is never rendered.
 */
final class TermsPagesTest extends TestCase
{
    use RefreshDatabase;

    private const BODY = "عنوان شرایط\n\nمتن **مهم** ادامه دارد\n\n<script>alert(1)</script>";

    #[Test]
    public function terms_root_redirects_to_the_current_version(): void
    {
        TermsService::seedInitialVersion('terms', 'شرایط استفاده', self::BODY);
        TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی');

        $this->get('/terms')->assertRedirect('/terms/0.1');
        $this->get('/privacy')->assertRedirect('/privacy/0.1');
    }

    #[Test]
    public function version_page_renders_markdown_but_strips_raw_html(): void
    {
        TermsService::seedInitialVersion('terms', 'شرایط استفاده', self::BODY);

        $response = $this->get('/terms/0.1');

        $response->assertOk();
        $response->assertSee('شرایط استفاده');
        $response->assertSee('نسخه 0.1');
        $response->assertSee('<strong>مهم</strong>', false);
        $response->assertDontSee('<script>', false);
    }

    #[Test]
    public function unknown_or_draft_versions_are_not_reachable(): void
    {
        TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن');
        DB::table('terms_documents')->insert([
            'type' => 'terms', 'version' => '9.9', 'title' => 'پیش‌نویس',
            'body' => 'پیش‌نویس', 'status' => 'draft', 'created_at' => now(),
        ]);

        $this->get('/terms/9.9')->assertNotFound();
        $this->get('/terms/8.8')->assertNotFound();
    }

    #[Test]
    public function b_t27_after_a_new_publish_the_root_serves_the_new_current(): void
    {
        TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن نسخه یک');
        // backdate v0.1 so current() is deterministic (second-precision ties
        // make orderByDesc ambiguous)
        DB::table('terms_documents')->where('type', 'terms')
            ->update(['effective_at' => now('UTC')->subMinute()->format('Y-m-d H:i:s')]);
        $now = now('UTC')->format('Y-m-d H:i:s');
        DB::table('terms_documents')->insert([
            'type' => 'terms', 'version' => '0.2', 'title' => 'شرایط استفاده',
            'body' => 'متن نسخه دو', 'body_sha256' => hash('sha256', 'متن نسخه دو'),
            'status' => 'published', 'requires_reacceptance' => true,
            'published_at' => $now, 'effective_at' => $now, 'created_at' => $now,
        ]);

        $this->get('/terms')->assertRedirect('/terms/0.2');
        $this->get('/terms/0.2')->assertOk()->assertSee('متن نسخه دو');
    }

    #[Test]
    public function without_any_published_version_the_page_is_404(): void
    {
        $this->get('/terms')->assertNotFound();
        $this->get('/privacy')->assertNotFound();
    }
}
