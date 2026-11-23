<?php

namespace App\Modules\Core\Support;

/**
 * پیاده‌سازی پیش‌فرض: هیچ ادمینی مالک نیست.
 * تا ساخت بخش C، عمل‌های وابسته به نقش مالک fail-closed رد می‌شوند.
 */
final class NullAdminPrivilege implements AdminPrivilege
{
    public function isOwner(?int $adminId): bool
    {
        return false;
    }
}
