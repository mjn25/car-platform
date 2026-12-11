<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * A §۵ / A-T07 تا A-T13: لاگ حسابرسی فقط‌افزودنی با زنجیره هش.
 * شبیه‌سازی شکست نوشتن با تغییر نام جدول انجام می‌شود (بدون دستور تخریبی).
 */
final class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        // فایل fallback آزمایشی پاک شود
        $fallback = storage_path('logs/audit-fallback.log');
        if (file_exists($fallback)) {
            unlink($fallback);
        }

        parent::tearDown();
    }

    #[Test]
    public function a_t07_update_on_audit_log_throws(): void
    {
        AuditLogger::record('user.login', Actor::user(1), Subject::make('user', 1));

        $row = DB::table('audit_logs')->first();

        $model = AuditLog::find($row->id);
        $model->ip = '1.2.3.4'; // dirty کردن برای فعال شدن رویداد updating
        $this->expectException(\LogicException::class);
        $model->save();
    }

    #[Test]
    public function a_t07_delete_via_eloquent_throws(): void
    {
        AuditLogger::record('user.login', Actor::user(1), Subject::make('user', 1));
        $id = DB::table('audit_logs')->first()->id;

        $model = AuditLog::find($id);
        $this->expectException(\LogicException::class);
        $model->delete();
    }

    #[Test]
    public function a_t08_meta_with_banned_key_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        AuditLogger::record('user.profile_updated', Actor::user(1), Subject::make('user', 1), [
            'fields' => 'name',
            'otp' => '123456',
        ]);
    }

    #[Test]
    public function a_t08_meta_with_full_phone_value_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        AuditLogger::record('otp.sent', Actor::guest(), null, [
            'phone_hash' => '09123456789', // شبیه شماره کامل — ممنوع
        ]);
    }

    #[Test]
    public function a_t08_meta_with_unknown_key_for_event_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        AuditLogger::record('user.login', Actor::user(1), Subject::make('user', 1), [
            'whatever' => 'x',
        ]);
    }

    #[Test]
    public function a_t09_chain_links_consecutive_rows(): void
    {
        AuditLogger::record('user.login', Actor::user(1), Subject::make('user', 1));
        AuditLogger::record('user.logout', Actor::user(1), Subject::make('user', 1));

        $rows = DB::table('audit_logs')->orderBy('id')->get(['id', 'prev_hash', 'row_hash']);

        $this->assertSame(2, $rows->count());
        $this->assertSame(str_repeat('0', 64), $rows[0]->prev_hash);
        $this->assertSame($rows[0]->row_hash, $rows[1]->prev_hash);
    }

    #[Test]
    public function a_t10_tampering_is_detected_by_verify(): void
    {
        AuditLogger::record('user.login', Actor::user(1), Subject::make('user', 1));
        AuditLogger::record('user.logout', Actor::user(1), Subject::make('user', 1));

        // دستکاری یک ستون در دیتابیس — شناسهٔ ردیف اول هاردکد نیست:
        // روی MariaDB شمارندهٔ AUTO_INCREMENT بین تست‌ها صفر نمی‌شود
        $firstId = (int) DB::table('audit_logs')->min('id');
        DB::table('audit_logs')->where('id', $firstId)->update(['ip' => '1.2.3.4']);

        $this->artisan('audit:verify')->assertExitCode(1);

        $output = $this->artisan('audit:verify');
        $output->expectsOutputToContain('First mismatching row id: '.$firstId);
    }

    #[Test]
    public function a_t11_critical_event_failure_rolls_back_the_operation(): void
    {
        // نوشتن لاگ شکست بخورد: سر زنجیره با DML حذف می‌شود (نه DDL —
        // ALTER TABLE روی MySQL ضمنی commit می‌کند و تراکنش harness را می‌شکند)
        DB::table('audit_chain_head')->delete();

        try {
            DB::transaction(function () {
                User::factory()->create();

                AuditLogger::record('user.registered', Actor::user(1), Subject::make('user', 1), [
                    'type' => 'personal',
                ]);
            });
            $this->fail('Critical audit failure must throw.');
        } catch (RuntimeException) {
            // انتظار دارد
        }

        // عملیات rollback شده باشد
        $this->assertSame(0, User::count());
    }

    #[Test]
    public function a_t11_non_critical_event_failure_continues_with_fallback(): void
    {
        DB::table('audit_chain_head')->delete();

        // غیربحرانی: عملیات ادامه می‌یابد و رویداد به fallback می‌رود
        DB::transaction(function () {
            User::factory()->create();

            AuditLogger::record('user.login', Actor::user(1), Subject::make('user', 1));
        });

        $this->assertSame(1, User::count());

        $fallback = storage_path('logs/audit-fallback.log');
        $this->assertFileExists($fallback);
        $lines = file($fallback, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $this->assertNotEmpty($lines);

        $payload = json_decode($lines[0], true);
        $this->assertSame('user.login', $payload['event']);
        $this->assertNotEmpty($payload['uid']);
    }

    #[Test]
    public function audit_replay_imports_fallback_rows_idempotently(): void
    {
        // یک رویداد غیربحرانی به fallback می‌رود (سر زنجیره موقتاً در دسترس نیست؛
        // حذف با DML نه DDL تا روی MySQL تراکنش ننشیند)
        DB::table('audit_chain_head')->delete();
        AuditLogger::record('user.login', Actor::user(1), Subject::make('user', 1));
        $this->assertFileExists(storage_path('logs/audit-fallback.log'));

        // سر زنجیره برمی‌گردد (زنجیره هنوز genesis است و ردیفی ندارد)
        DB::table('audit_chain_head')->insert([
            'id' => 1,
            'last_id' => 0,
            'last_hash' => AuditLogger::GENESIS_HASH,
        ]);

        $this->artisan('audit:replay')->assertExitCode(0);
        $this->assertSame(1, DB::table('audit_logs')->count());

        // زنجیره پس از replay معتبر بماند
        $this->artisan('audit:verify')->assertExitCode(0);

        // اجرای دوباره: ایدمپوتنت — ردیف جدید اضافه نمی‌شود
        $this->artisan('audit:replay')->assertExitCode(0);
        $this->assertSame(1, DB::table('audit_logs')->count());
    }

    #[Test]
    public function a_t12_prune_keeps_legal_holds_and_creates_checkpoint(): void
    {
        AuditLogger::record('user.login', Actor::user(1), Subject::make('user', 1));
        AuditLogger::record('user.login', Actor::user(2), Subject::make('user', 2));
        AuditLogger::record('ad.created', Actor::user(3), Subject::make('ad', 5));

        // ردیف‌ها را قدیمی می‌کنیم (بیش از ۲۴ ماه)
        $old = now('UTC')->subMonths(25)->format('Y-m-d H:i:s.u');
        DB::table('audit_logs')->update(['occurred_at' => $old]);

        // legal hold روی user 1 (قرارداد پیش‌نویس L)
        DB::table('legal_holds')->insert([
            'subject_type' => 'user',
            'subject_id' => 1,
            'reason' => 'test hold',
            'created_at' => now('UTC'),
        ]);

        $this->artisan('audit:prune')->assertExitCode(0);

        $this->assertSame(1, DB::table('audit_logs')->count());
        $this->assertSame(1, DB::table('audit_chain_checkpoints')->count());
        // فقط ردیف دارای hold مانده است
        $row = DB::table('audit_logs')->first();
        $this->assertSame('user', $row->subject_type);
        $this->assertSame(1, (int) $row->subject_id);

        // verify بعد از prune هم موفق باشد
        $this->artisan('audit:verify')->assertExitCode(0);
    }

    #[Test]
    public function a_t13_unknown_event_throws_in_test_env(): void
    {
        $this->expectException(RuntimeException::class);
        AuditLogger::record('made.up.event', Actor::system());
    }
}
