<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Support\AdminPrivilege;
use App\Modules\Core\Support\Settings\SettingRegistry;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * A §۴ / A-T01 تا A-T06: رجیستری تایپ‌دار تنظیمات.
 */
final class SettingsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A §۴.۳: قلمرو رجیستری — کلید باید تعریف‌شده باشد.
     */
    private function unknownKey(): string
    {
        return 'totally.unknown.key';
    }

    #[Test]
    public function a_t01_set_with_unregistered_key_throws(): void
    {
        $this->expectException(RuntimeException::class);
        Settings::set($this->unknownKey(), 123, 1, 'دلیل معتبر تست است');
    }

    #[Test]
    public function a_t01_get_with_unregistered_key_throws_in_test_env(): void
    {
        $this->expectException(RuntimeException::class);
        Settings::get($this->unknownKey());
    }

    #[Test]
    public function a_t02_set_below_min_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('حداقل');

        Settings::set('otp.expire_seconds', 10, 1, 'تلاش برای مقدار زیر حداقل');
    }

    #[Test]
    public function a_t02_set_above_max_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('حداکثر');

        Settings::set('otp.expire_seconds', 601, 1, 'تلاش برای مقدار بالای حداکثر');
    }

    #[Test]
    public function a_t02_set_invalid_enum_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        Settings::set('ads.moderation_mode', 'always_auto', 1, 'مقدار خارج از فهرست مجاز');
    }

    #[Test]
    public function a_t02_set_non_integer_for_int_key_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        Settings::set('otp.expire_seconds', 'abc', 1, 'مقدار غیرعددی برای کلید عددی');
    }

    #[Test]
    public function a_t03_set_without_reason_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        Settings::set('otp.expire_seconds', 180, 1, '');
    }

    #[Test]
    public function a_t03_set_with_short_reason_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        Settings::set('otp.expire_seconds', 180, 1, 'کوتاه');
    }

    #[Test]
    public function a_t04_successful_set_creates_history_and_audit_and_clears_cache(): void
    {
        // کش با پیش‌فرض گرم شود
        $this->assertSame(120, Settings::get('otp.expire_seconds'));

        Settings::set('otp.expire_seconds', 240, 7, 'افزایش مهلت کد برای تست دستی');

        // یک ردیف override
        $this->assertDatabaseHas('settings', ['key' => 'otp.expire_seconds', 'updated_by_admin_id' => 7]);

        // یک ردیف تاریخچه با old/new
        $history = DB::table('settings_history')->where('key', 'otp.expire_seconds')->get();
        $this->assertCount(1, $history);
        $this->assertSame(120, json_decode((string) $history[0]->old_value, true));
        $this->assertSame(240, json_decode((string) $history[0]->new_value, true));
        $this->assertSame(7, $history[0]->changed_by_admin_id);

        // یک لاگ حسابرسی settings.changed با meta درست
        $audit = DB::table('audit_logs')->where('event_type', 'settings.changed')->get();
        $this->assertCount(1, $audit);
        $meta = json_decode((string) $audit[0]->meta, true);
        $this->assertSame('otp.expire_seconds', $meta['key']);
        $this->assertSame(120, $meta['old']);
        $this->assertSame(240, $meta['new']);

        // کش پاک شده باشد: مقدار جدید برگردد نه پیش‌فرض
        $this->assertSame(240, Settings::get('otp.expire_seconds'));
        $this->assertSame(240, Cache::get('settings.all')['otp.expire_seconds']);
    }

    #[Test]
    public function a_t04_set_adds_second_history_row_on_change(): void
    {
        Settings::set('otp.expire_seconds', 180, 7, 'اولین تغییر برای آزمون تاریخچه');
        Settings::set('otp.expire_seconds', 240, 7, 'دومین تغییر برای آزمون تاریخچه');

        $this->assertDatabaseCount('settings_history', 2);
        $rows = DB::table('settings_history')->orderBy('id')->get();
        $this->assertSame(120, json_decode((string) $rows[0]->old_value, true));
        $this->assertSame(180, json_decode((string) $rows[1]->old_value, true));
    }

    #[Test]
    public function a_t05_get_without_override_returns_typed_default(): void
    {
        // int نه string
        $this->assertSame(120, Settings::get('otp.expire_seconds'));
        $this->assertIsInt(Settings::get('otp.expire_seconds'));

        // bool نه int/string
        $this->assertFalse(Settings::get('payments.enabled'));
        $this->assertIsBool(Settings::get('payments.enabled'));

        // enum string
        $this->assertSame('auto_then_manual', Settings::get('ads.moderation_mode'));
    }

    #[Test]
    public function a_t06_second_confirm_key_without_flag_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        Settings::set('payments.enabled', true, 1, 'فعال‌سازی پرداخت برای تست قواعد');
    }

    #[Test]
    public function a_t06_second_confirm_key_with_non_owner_admin_is_rejected(): void
    {
        // AdminPrivilege پیش‌فرض (NullAdminPrivilege): هیچ‌کس مالک نیست → حتی با تأیید دوم رد می‌شود
        $this->expectException(RuntimeException::class);
        Settings::set('payments.enabled', true, 5, 'فعال‌سازی پرداخت برای تست قواعد', secondConfirmed: true);
    }

    #[Test]
    public function a_t06_second_confirm_key_with_owner_and_confirmation_succeeds(): void
    {
        $this->app->bind(AdminPrivilege::class, fn () => new OwnerAdminPrivilegeStub);

        Settings::set('payments.enabled', true, 1, 'فعال‌سازی پرداخت پس از ثبت اینماد', secondConfirmed: true);

        $this->assertTrue(Settings::get('payments.enabled'));

        // sensitive: مقدار قدیم/جدید در لاگ نمی‌آید، فقط نشان «تغییر کرد»
        $meta = json_decode(
            (string) DB::table('audit_logs')->where('event_type', 'settings.changed')->value('meta'),
            true
        );
        $this->assertSame(Settings::SENSITIVE_MARKER, $meta['old']);
        $this->assertSame(Settings::SENSITIVE_MARKER, $meta['new']);
    }

    #[Test]
    public function all_returns_every_registry_key_with_defaults(): void
    {
        $all = Settings::all();

        // A §۴.۴: همه کلیدها تعریف شده‌اند
        $this->assertArrayHasKey('otp.expire_seconds', $all);
        $this->assertArrayHasKey('limits.daily.personal', $all);
        $this->assertArrayHasKey('retention.ads_server_months', $all);
        $this->assertArrayHasKey('rank.weight.verified', $all);
        $this->assertCount(count(SettingRegistry::keys()), $all);
    }

    #[Test]
    public function override_is_persisted_and_read_back_after_cache_flush(): void
    {
        Settings::set('ads.active_days', 45, 7, 'تمدید دوره فعال‌بودن آگهی‌ها');
        Cache::forget(Settings::CACHE_KEY);

        $this->assertSame(45, Settings::get('ads.active_days'));
    }

    /**
     * A §۵.۳/§۴.۶: شکست رویداد بحرانی → تراکنش عملیات rollback شود (قرارداد مشترک با A-T11).
     */
    #[Test]
    public function failed_critical_audit_rolls_back_setting_write(): void
    {
        // head زنجیره را حذف می‌کنیم تا نوشتن لاگ بحرانی شکست بخورد
        DB::table('audit_chain_head')->where('id', 1)->delete();

        try {
            Settings::set('otp.expire_seconds', 300, 7, 'تست rollback هنگام شکست لاگ');
            $this->fail('Expected RuntimeException from AuditLogger.');
        } catch (RuntimeException) {
            // fail-closed انتظار می‌رود
        }

        // هیچ ردیفی از عملیات باقی نمانده باشد
        $this->assertDatabaseMissing('settings', ['key' => 'otp.expire_seconds']);
        $this->assertDatabaseCount('settings_history', 0);
        $this->assertSame(120, Settings::get('otp.expire_seconds'));
    }
}

/**
 * قلمرو رجیستری — stub مالک برای تست‌های مسیر مثبت A-T06.
 */
final class OwnerAdminPrivilegeStub implements AdminPrivilege
{
    public function isOwner(?int $adminId): bool
    {
        return $adminId !== null && $adminId === 1;
    }
}
