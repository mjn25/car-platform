<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A §۶.۱: سند شرایط/حریم خصوصی — نسخه‌بندی و انتشار فقط‌افزودنی.
 * پس از published هیچ فیلدی تغییر نمی‌کند (قید سرویس TermsService).
 */
final class TermsDocument extends Model
{
    public const TYPE_TERMS = 'terms';

    public const TYPE_PRIVACY = 'privacy';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_RETIRED = 'retired';

    protected $table = 'terms_documents';

    public $timestamps = false;

    protected $fillable = [
        'type',
        'version',
        'title',
        'body',
        'body_sha256',
        'status',
        'requires_reacceptance',
        'published_at',
        'effective_at',
        'created_by_admin_id',
        'created_at',
    ];

    protected $casts = [
        'requires_reacceptance' => 'boolean',
        'published_at' => 'datetime:6',
        'effective_at' => 'datetime:6',
        'created_at' => 'datetime:6',
    ];

    protected static function booted(): void
    {
        // A §۶.۲.۱: پس از published هیچ فیلدی تغییر نمی‌کند (انتشار از مسیر TermsService است؛
        // گذار draft→published در همان درج اول مجاز است چون original هنوز draft است).
        self::updating(function (self $doc): void {
            if ($doc->getOriginal('status') !== self::STATUS_DRAFT) {
                throw new \LogicException(__('terms.errors.immutable'));
            }
        });

        // A §۶.۲.۵: نسخه‌های قدیمی هرگز حذف نمی‌شوند (مدرک حقوقی).
        self::deleting(function (): void {
            throw new \LogicException(__('terms.errors.immutable'));
        });
    }
}
