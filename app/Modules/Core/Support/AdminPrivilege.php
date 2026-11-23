<?php

namespace App\Modules\Core\Support;

/**
 * A §۴.۶/§۶.۲: قرارداد تشخیص نقش ادمین برای عمل‌های حساس
 * (تغییر کلیدهای requires_second_confirm، انتشار شرایط).
 *
 * پیاده‌سازی واقعی (نقش مالک از spatie/permission + Re-auth) در بخش C ساخته می‌شود؛
 * پیاده‌سازی پیش‌فرض هیچ‌کس را مالک نمی‌داند (fail-closed).
 */
interface AdminPrivilege
{
    public function isOwner(?int $adminId): bool;
}
