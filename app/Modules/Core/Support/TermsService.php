<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Models\TermsDocument;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * A §۶: شرایط استفاده و حریم خصوصی — نسخه‌بندی، انتشار، نسخه جاری و پذیرش لازم.
 *
 * - سند منتشرشده تغییرناپذیر است؛ اصلاح = نسخه جدید.
 * - «نسخه جاری» = آخرین published با effective_at ≤ الان (status منبع حقیقت نیست؛ effective_at است).
 * - ثبت پذیرش در بخش B است (جدول terms_acceptances)؛ ولی منطق «چه چیزی لازم است» اینجاست (A §۶.۳).
 */
final class TermsService
{
    /** A §۶.۱ */
    public const TYPES = [TermsDocument::TYPE_TERMS, TermsDocument::TYPE_PRIVACY];

    /**
     * A §۶.۲.۳ + §۶.۳: نسخه جاری هر نوع.
     */
    public static function current(string $type): ?TermsDocument
    {
        self::assertType($type);

        /** @var TermsDocument|null */
        return TermsDocument::query()
            ->where('type', $type)
            ->where('status', TermsDocument::STATUS_PUBLISHED)
            ->where('effective_at', '<=', Carbon::now('UTC'))
            ->orderByDesc('effective_at')
            ->first();
    }

    /**
     * A §۶.۳: اسنادی که کاربر باید بپذیرد.
     * نیاز به پذیرش: هیچ پذیرشی برای نوع جاری ندارد، یا نسخه جاری requires_reacceptance=true است
     * و کاربر نسخه جدیدتر یا مساوی آن را نپذیرفته.
     *
     * @param  Authenticatable|int  $user  کاربر یا شناسه کاربر
     * @return Collection<int, TermsDocument>
     */
    public static function pendingFor(Authenticatable|int $user): Collection
    {
        $userId = $user instanceof Authenticatable ? (int) $user->getAuthIdentifier() : $user;

        $pending = collect();

        foreach (self::TYPES as $type) {
            $current = self::current($type);
            if ($current === null) {
                continue;
            }

            $acceptedVersions = DB::table('terms_acceptances')
                ->where('user_id', $userId)
                ->where('type', $type)
                ->pluck('version');

            $hasCurrentOrNewer = $acceptedVersions->contains(
                fn (string $version): bool => version_compare($version, $current->version, '>=')
            );

            $needsAcceptance = $acceptedVersions->isEmpty()
                || ($current->requires_reacceptance && ! $hasCurrentOrNewer);

            if ($needsAcceptance) {
                $pending->push($current);
            }
        }

        return $pending;
    }

    /**
     * A §۶.۲.۲: انتشار — فقط نقش مالک؛ body_sha256 محاسبه؛ effective_at ≥ الان؛
     * لاگ terms.published؛ نسخه‌های قبلی منتشرشده پس از اجرای نسخه جدید retired می‌شوند
     * (برای انتشار فوری همین‌جا؛ برای effective_at آینده از retireSuperseded در Job بعدی).
     *
     * @param  int|null  $adminId  شناسه ادمین مالک؛ null فقط برای سیستم مجاز نیست
     */
    public static function publish(TermsDocument $doc, ?int $adminId, ?Carbon $effectiveAt = null): TermsDocument
    {
        if (! app(AdminPrivilege::class)->isOwner($adminId)) {
            throw new RuntimeException(__('terms.errors.owner_required'));
        }

        return self::doPublish($doc, $adminId, $effectiveAt, Actor::admin($adminId));
    }

    /**
     * فقط برای seeder نسخه ۰٫۱ راهنما (A §۶.۲.۶) — بازیگر system؛
     * برای محتوای واقعی هرگز استفاده نشود (چک‌لیست لانچ سند O).
     */
    public static function seedInitialVersion(string $type, string $title, string $body): TermsDocument
    {
        $doc = new TermsDocument([
            'type' => $type,
            'version' => '0.1',
            'title' => $title,
            'body' => $body,
            'status' => TermsDocument::STATUS_DRAFT,
            'requires_reacceptance' => false,
            'created_by_admin_id' => null,
            'created_at' => Carbon::now('UTC'),
        ]);
        $doc->save();

        return self::doPublish($doc, null, null, Actor::system());
    }

    /**
     * A §۶.۲.۵: نسخه‌های قدیمی هرگز حذف نمی‌شوند؛ این متد فقط وضعیت publishedهای
     * فوق‌گذشته (غیر از جدیدترینِ اجراشده) را retired می‌کند.
     */
    public static function retireSuperseded(string $type): int
    {
        self::assertType($type);

        return DB::transaction(function () use ($type): int {
            $current = self::current($type);
            if ($current === null) {
                return 0;
            }

            return TermsDocument::query()
                ->where('type', $type)
                ->where('status', TermsDocument::STATUS_PUBLISHED)
                ->where('id', '!=', $current->id)
                ->where('effective_at', '<=', Carbon::now('UTC'))
                ->update(['status' => TermsDocument::STATUS_RETIRED]);
        });
    }

    /** مسیر مشترک انتشار (publish/seed). داخل تراکنش: انتشار + بازنشستن قبلی‌ها + لاگ. */
    private static function doPublish(
        TermsDocument $doc,
        ?int $adminId,
        ?Carbon $effectiveAt,
        Actor $actor,
    ): TermsDocument {
        if ($doc->status !== TermsDocument::STATUS_DRAFT) {
            throw new RuntimeException(__('terms.errors.not_draft'));
        }

        $now = Carbon::now('UTC');
        $effectiveAt ??= $now;
        // تلورانس یک‌ثانیه برای اختلاف ساعت درون همان درخواست
        if ($effectiveAt->timezone('UTC')->lt($now->copy()->subSecond())) {
            throw new RuntimeException(__('terms.errors.effective_in_past'));
        }

        return DB::transaction(function () use ($doc, $effectiveAt, $actor): TermsDocument {
            $doc->body_sha256 = hash('sha256', $doc->body);
            $doc->status = TermsDocument::STATUS_PUBLISHED;
            $doc->published_at = Carbon::now('UTC');
            $doc->effective_at = $effectiveAt->timezone('UTC');
            $doc->save();

            if ($doc->effective_at->lte(Carbon::now('UTC'))) {
                // A §۶.۲.۲: نسخه قبلی هم‌نوع پس از اجرای نسخه جدید retired می‌شود.
                TermsDocument::query()
                    ->where('type', $doc->type)
                    ->where('status', TermsDocument::STATUS_PUBLISHED)
                    ->where('id', '!=', $doc->id)
                    ->update(['status' => TermsDocument::STATUS_RETIRED]);
            }

            AuditLogger::record(
                'terms.published',
                $actor,
                Subject::make('terms_document', (int) $doc->id),
                [
                    'type' => $doc->type,
                    'version' => $doc->version,
                    'requires_reacceptance' => $doc->requires_reacceptance,
                ],
                true
            );

            return $doc->refresh();
        }, 3);
    }

    private static function assertType(string $type): void
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new RuntimeException(__('terms.errors.invalid_type'));
        }
    }
}
