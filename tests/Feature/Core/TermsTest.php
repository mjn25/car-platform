<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Models\TermsDocument;
use App\Modules\Core\Support\AdminPrivilege;
use App\Modules\Core\Support\TermsService;
use Database\Seeders\TermsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * A §۶ / A-T14 تا A-T17: نسخه‌بندی شرایط و حریم خصوصی.
 */
final class TermsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // انتشار از مسیر سرویس فقط با نقش مالک ممکن است؛ در تست مالک مجازی ثبت می‌شود
        $this->app->bind(AdminPrivilege::class, fn () => new class implements AdminPrivilege
        {
            public function isOwner(?int $adminId): bool
            {
                return $adminId !== null;
            }
        });
    }

    private function draft(string $type, string $version, string $body, bool $requires = false): TermsDocument
    {
        return TermsDocument::query()->create([
            'type' => $type,
            'version' => $version,
            'title' => 'سند تست '.$version,
            'body' => $body,
            'status' => TermsDocument::STATUS_DRAFT,
            'requires_reacceptance' => $requires,
            'created_by_admin_id' => 1,
            'created_at' => Carbon::now('UTC'),
        ]);
    }

    #[Test]
    public function a_t14_editing_body_of_published_document_is_forbidden(): void
    {
        $doc = $this->draft(TermsDocument::TYPE_TERMS, '1.0', 'متن اولیه شرایط');
        TermsService::publish($doc, 1);

        $published = TermsDocument::query()->findOrFail($doc->id);
        $published->body = 'متن دستکاری‌شده';

        $this->expectException(LogicException::class);
        $published->save();
    }

    #[Test]
    public function a_t14_editing_version_or_title_of_published_is_forbidden(): void
    {
        $doc = $this->draft(TermsDocument::TYPE_PRIVACY, '1.0', 'متن حریم خصوصی');
        TermsService::publish($doc, 1);

        $published = TermsDocument::query()->findOrFail($doc->id);
        $published->version = '9.9';

        $this->expectException(LogicException::class);
        $published->save();
    }

    #[Test]
    public function a_t14_published_document_is_never_deletable(): void
    {
        $doc = $this->draft(TermsDocument::TYPE_TERMS, '1.0', 'متن اولیه');
        TermsService::publish($doc, 1);

        $published = TermsDocument::query()->findOrFail($doc->id);
        $this->expectException(LogicException::class);
        $published->delete();
    }

    #[Test]
    public function a_t15_current_returns_only_effective_published_document(): void
    {
        $this->assertNull(TermsService::current(TermsDocument::TYPE_TERMS));

        $doc = $this->draft(TermsDocument::TYPE_TERMS, '1.0', 'متن اجراشده');
        TermsService::publish($doc, 1);

        $this->assertSame('1.0', TermsService::current(TermsDocument::TYPE_TERMS)?->version);

        // سند با effective_at آینده هنوز جاری نیست
        $future = $this->draft(TermsDocument::TYPE_TERMS, '2.0', 'متن آینده');
        TermsService::publish($future, 1, Carbon::now('UTC')->addDays(10));

        $this->assertSame('1.0', TermsService::current(TermsDocument::TYPE_TERMS)?->version);
        $this->assertSame(TermsDocument::STATUS_PUBLISHED, $future->refresh()->status);
    }

    #[Test]
    public function a_t15_future_document_becomes_current_after_effective_date(): void
    {
        $doc = $this->draft(TermsDocument::TYPE_TERMS, '1.0', 'متن اولیه');
        TermsService::publish($doc, 1);

        $future = $this->draft(TermsDocument::TYPE_TERMS, '2.0', 'متن آینده');
        TermsService::publish($future, 1, Carbon::now('UTC')->addDays(10));

        Carbon::setTestNow(Carbon::now('UTC')->addDays(11));
        $this->assertSame('2.0', TermsService::current(TermsDocument::TYPE_TERMS)?->version);

        Carbon::setTestNow(); // پاک‌سازی
    }

    #[Test]
    public function a_t16_publish_stores_correct_body_sha256(): void
    {
        $body = 'متن شرایط برای آزمون هش';
        $doc = $this->draft(TermsDocument::TYPE_TERMS, '1.0', $body);
        TermsService::publish($doc, 1);

        $this->assertSame(hash('sha256', $body), $doc->refresh()->body_sha256);
        $this->assertSame(TermsDocument::STATUS_PUBLISHED, $doc->status);
        $this->assertNotNull($doc->published_at);
        $this->assertNotNull($doc->effective_at);
    }

    #[Test]
    public function a_t16_single_character_change_changes_hash(): void
    {
        $doc1 = $this->draft(TermsDocument::TYPE_TERMS, '1.0', 'متن شرایط نسخه یک');
        TermsService::publish($doc1, 1);

        $doc2 = $this->draft(TermsDocument::TYPE_TERMS, '1.1', 'متن شرایط نسخه یك'); // یک کاراکتر متفاوت
        TermsService::publish($doc2, 1);

        $this->assertNotSame($doc1->body_sha256, $doc2->refresh()->body_sha256);
    }

    #[Test]
    public function a_t16_publish_logs_critical_audit_event(): void
    {
        $doc = $this->draft(TermsDocument::TYPE_TERMS, '1.0', 'متن اولیه');
        TermsService::publish($doc, 1);

        $audit = DB::table('audit_logs')->where('event_type', 'terms.published')->get();
        $this->assertCount(1, $audit);
        $meta = json_decode((string) $audit[0]->meta, true);
        $this->assertSame('terms', $meta['type']);
        $this->assertSame('1.0', $meta['version']);
        $this->assertFalse($meta['requires_reacceptance']);
    }

    #[Test]
    public function a_t16_publish_is_owner_only(): void
    {
        $doc = $this->draft(TermsDocument::TYPE_TERMS, '1.0', 'متن اولیه');

        // ادمین غیرمالک (هیچ‌کس مالک نیست)
        $this->app->bind(AdminPrivilege::class, fn () => new class implements AdminPrivilege
        {
            public function isOwner(?int $adminId): bool
            {
                return false;
            }
        });

        $this->expectException(RuntimeException::class);
        TermsService::publish($doc, 5);
    }

    #[Test]
    public function a_t17_no_reacceptance_needed_for_non_forcing_new_version(): void
    {
        $userId = $this->userWithAcceptance('1.0');

        // نسخه ۱.۱ بدون اجبار → لیست خالی
        $doc = $this->draft(TermsDocument::TYPE_TERMS, '1.1', 'متن اصلاح نگارشی', requires: false);
        TermsService::publish($doc, 1);

        $pending = TermsService::pendingFor($userId);
        $this->assertTrue($pending->isEmpty());
    }

    #[Test]
    public function a_t17_reacceptance_required_version_is_pending(): void
    {
        $userId = $this->userWithAcceptance('1.0');

        // نسخه ۲.۰ با اجبار → شامل لیست
        $doc = $this->draft(TermsDocument::TYPE_TERMS, '2.0', 'متن تغییر بنیادی', requires: true);
        TermsService::publish($doc, 1);

        $pending = TermsService::pendingFor($userId);
        $this->assertCount(1, $pending);
        $this->assertSame('2.0', $pending->first()->version);
    }

    #[Test]
    public function a_t17_user_without_any_acceptance_is_pending_for_both_types(): void
    {
        $userId = 500;

        $this->draft(TermsDocument::TYPE_TERMS, '1.0', 'شرایط');
        $this->draft(TermsDocument::TYPE_PRIVACY, '1.0', 'حریم');
        TermsService::publish(TermsDocument::query()->where('type', 'terms')->where('version', '1.0')->firstOrFail(), 1);
        TermsService::publish(TermsDocument::query()->where('type', 'privacy')->where('version', '1.0')->firstOrFail(), 1);

        $pending = TermsService::pendingFor($userId);
        $this->assertCount(2, $pending);
    }

    #[Test]
    public function a_t17_accepted_newer_version_is_not_pending(): void
    {
        // کاربر نسخه ۲.۰ را پذیرفته اما جاری ۱.۰ است (مثل بازگشت به عقب) → پذیرش لازم نیست
        $userId = $this->userWithAcceptance('2.0');

        $pending = TermsService::pendingFor($userId);
        $this->assertTrue($pending->isEmpty());
    }

    #[Test]
    public function seed_initial_versions_are_current_and_idempotent(): void
    {
        $this->seedTerms();
        $this->seedTerms(); // اجرای دوباره ایدمپوتنت

        $this->assertSame('0.1', TermsService::current(TermsDocument::TYPE_TERMS)?->version);
        $this->assertSame('0.1', TermsService::current(TermsDocument::TYPE_PRIVACY)?->version);
        $this->assertDatabaseCount('terms_documents', 2);
    }

    #[Test]
    public function publishing_supersedes_previous_published_version(): void
    {
        $doc1 = $this->draft(TermsDocument::TYPE_TERMS, '1.0', 'متن اول');
        TermsService::publish($doc1, 1);

        $doc2 = $this->draft(TermsDocument::TYPE_TERMS, '1.1', 'متن دوم');
        TermsService::publish($doc2, 1);

        $this->assertSame(TermsDocument::STATUS_RETIRED, $doc1->refresh()->status);
        $this->assertSame(TermsDocument::STATUS_PUBLISHED, $doc2->status);
        $this->assertSame('1.1', TermsService::current(TermsDocument::TYPE_TERMS)?->version);
    }

    #[Test]
    public function invalid_type_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        TermsService::current('cookie-policy');
    }

    /** کاربر با یک پذیرش ثبت‌شده برای terms نسخه معیافته. */
    private function userWithAcceptance(string $version): int
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'کاربر آزمون',
            'email' => 'terms-test-'.uniqid().'@example.test',
            'password' => bcrypt('secret-password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $doc = $this->draft(TermsDocument::TYPE_TERMS, '1.0', 'شرایط اولیه');
        TermsService::publish($doc, 1);

        DB::table('terms_acceptances')->insert([
            'user_id' => $userId,
            'terms_document_id' => $doc->id,
            'type' => TermsDocument::TYPE_TERMS,
            'version' => $version,
            'body_sha256' => $doc->body_sha256,
            'ip' => '127.0.0.1',
            'user_agent' => 'TestSuite',
            'accepted_at' => Carbon::now('UTC')->format('Y-m-d H:i:s.u'),
        ]);

        return (int) $userId;
    }

    private function seedTerms(): void
    {
        $seeder = new TermsSeeder;
        $seeder->run();
    }
}
