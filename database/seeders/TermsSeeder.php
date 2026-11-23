<?php

namespace Database\Seeders;

use App\Modules\Core\Models\TermsDocument;
use App\Modules\Core\Support\TermsService;
use Illuminate\Database\Seeder;

/**
 * A §۶.۲.۶: seed اولیه — نسخه ۰٫۱ با متن راهنما؛
 * ممنوع: لانش عمومی با این متن (چک‌لیست سند O جایگزینی را کنترل می‌کند).
 */
final class TermsSeeder extends Seeder
{
    public const PLACEHOLDER_TEXT = 'پیش‌نویس؛ این متن راهنما است و باید پیش از لانچ با نسخه نهایی وکیل‌تأییدشده جایگزین شود.';

    public function run(): void
    {
        foreach ([TermsDocument::TYPE_TERMS, TermsDocument::TYPE_PRIVACY] as $type) {
            if (TermsDocument::query()->where('type', $type)->where('version', '0.1')->exists()) {
                continue; // ایدمپوتنت
            }

            TermsService::seedInitialVersion(
                $type,
                $type === TermsDocument::TYPE_TERMS ? 'شرایط استفاده (نسخه راهنما ۰٫۱)' : 'سیاست حریم خصوصی (نسخه راهنما ۰٫۱)',
                self::PLACEHOLDER_TEXT
            );
        }
    }
}
