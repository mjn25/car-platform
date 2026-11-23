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
 * A §6: terms of use and privacy — versioning, publishing, current version
 * and required acceptance.
 *
 * - A published document is immutable; correction means a new version.
 * - "Current version" = latest published with effective_at <= now (status is
 *   not the source of truth; effective_at is).
 * - Recording an acceptance belongs to module B (terms_acceptances table);
 *   the "what is required" logic lives here (A §6.3).
 */
final class TermsService
{
    /** A §6.1 */
    public const TYPES = [TermsDocument::TYPE_TERMS, TermsDocument::TYPE_PRIVACY];

    /**
     * A §6.2.3 + §6.3: current version of a type.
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
     * A §6.3: documents the user must accept.
     * Acceptance needed: no acceptance for the current version at all, or the
     * current version has requires_reacceptance=true and the user has not
     * accepted a version equal or newer.
     *
     * @param  Authenticatable|int  $user  user or user id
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
     * A §6.2.2: publishing — owner role only; body_sha256 computed;
     * effective_at >= now; terms.published log; previous published versions of
     * the same type become retired once the new version takes effect (for
     * immediate publishing it happens here; for a future effective_at via
     * retireSuperseded in a later job).
     *
     * @param  int|null  $adminId  owner admin id; null is never allowed here
     */
    public static function publish(TermsDocument $doc, ?int $adminId, ?Carbon $effectiveAt = null): TermsDocument
    {
        if (! app(AdminPrivilege::class)->isOwner($adminId)) {
            throw new RuntimeException(__('terms.errors.owner_required'));
        }

        return self::doPublish($doc, $adminId, $effectiveAt, Actor::admin($adminId));
    }

    /**
     * Only for the seeder's guide version 0.1 (A §6.2.6) — system actor;
     * never use it for real content (launch checklist of document O).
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
     * A §6.2.5: old versions are never deleted; this method only marks
     * superseded published versions (everything except the newest effective
     * one) as retired.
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

    /** Shared publishing path (publish/seed). Inside a transaction: publish + retire predecessors + audit log. */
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
        // one-second tolerance for clock skew within the same request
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
                // A §6.2.2: previous published versions of the same type become retired
                // once the new version takes effect.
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
