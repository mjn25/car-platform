<?php

namespace Database\Seeders;

use App\Modules\Core\Models\TermsDocument;
use App\Modules\Core\Support\TermsService;
use Illuminate\Database\Seeder;

/**
 * A §6.2.6: initial seed — guide version 0.1;
 * forbidden: launching publicly with this text (the document O launch
 * checklist controls its replacement).
 */
final class TermsSeeder extends Seeder
{
    public const PLACEHOLDER_TEXT = 'پیش‌نویس؛ این متن راهنما است و باید پیش از لانچ با نسخه نهایی وکیل‌تأییدشده جایگزین شود.';

    public function run(): void
    {
        foreach ([TermsDocument::TYPE_TERMS, TermsDocument::TYPE_PRIVACY] as $type) {
            if (TermsDocument::query()->where('type', $type)->where('version', '0.1')->exists()) {
                continue; // idempotent
            }

            TermsService::seedInitialVersion(
                $type,
                $type === TermsDocument::TYPE_TERMS ? 'شرایط استفاده (نسخه راهنما ۰٫۱)' : 'سیاست حریم خصوصی (نسخه راهنما ۰٫۱)',
                $type === TermsDocument::TYPE_PRIVACY
                    ? self::PLACEHOLDER_TEXT.' آمار بازدید آگهی‌ها به‌صورت ناشناس و بدون کوکی ردیابی و بدون ذخیرهٔ آی‌پی شمرده می‌شود.'
                    : self::PLACEHOLDER_TEXT
            );
        }
    }
}
