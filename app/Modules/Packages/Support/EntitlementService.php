<?php

namespace App\Modules\Packages\Support;

use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Support\Facades\DB;

/**
 * M §6.3 — grant/lifecycle of ad entitlements. Statuses: an ad that is
 * active → active; draft/pending_review → scheduled; the tick (§12) moves
 * them, ends them on ad death (expired/sold/deleted/suspended) and pauses
 * on re-review. The pin respects pin.max_per_list per model list (M-T15)
 * and the PUBLIC surface of the query exposes ONLY badges/pinned (M-T17).
 */
final class EntitlementService
{
    /** The feature keys of ad packs that become entitlement rows. */
    private const KINDS = ['green_badge', 'auto_bump', 'related', 'pin', 'sms_notify'];

    /** @param array<string, mixed> $snapshot */
    public function grantFromSnapshot(int $adId, int $orderId, array $snapshot): void
    {
        $ad = DB::table('ads')->where('id', $adId)->first();
        if ($ad === null) {
            return;
        }
        $now = TehranClock::now()->utc();
        $adActive = (string) $ad->status === 'active';
        $starts = $adActive ? $now : null; // null = scheduled until the ad activates (M-T12)

        foreach (self::KINDS as $kind) {
            if (! array_key_exists($kind, $snapshot)) {
                continue;
            }
            $params = is_array($snapshot[$kind]) ? $snapshot[$kind] : ['enabled' => $snapshot[$kind]];
            $ends = null;
            if ($kind === 'pin') {
                $hours = max(1, (int) ($snapshot['pin_hours']['hours'] ?? 24));
                $ends = $adActive ? $now->copy()->addHours($hours) : null;
                $params['hours'] = $hours;
            }
            $status = $this->initialStatus($adId, $kind, $adActive);
            $id = DB::table('ad_entitlements')->insertGetId([
                'ad_id' => $adId,
                'kind' => $kind,
                'params' => json_encode($params, JSON_UNESCAPED_UNICODE),
                'starts_at' => $starts,
                'ends_at' => $ends,
                'status' => $status,
                'source_order_id' => $orderId,
                'granted_by_admin_id' => null,
            ]);
            AuditLogger::record('entitlement.granted', meta: ['entitlement_id' => $id, 'ad_id' => $adId, 'kind' => $kind]);
        }
    }

    /** M-T15: more pins than the cap stay queued (scheduled) per model list. */
    private function initialStatus(int $adId, string $kind, bool $adActive): string
    {
        if (! $adActive) {
            return 'scheduled';
        }
        if ($kind === 'pin') {
            $ad = DB::table('ads')->where('id', $adId)->first();
            $cap = max(1, (int) Settings::get('pin.max_per_list'));
            $activePins = DB::table('ad_entitlements')->where('kind', 'pin')->where('status', 'active')
                ->whereIn('ad_id', DB::table('ads')->where('model_id', (int) $ad->model_id)->select('id'))
                ->count();

            return $activePins >= $cap ? 'scheduled' : 'active';
        }

        return 'active';
    }

    /** M §12 — entitlements:tick every 5 minutes. */
    public function tick(): int
    {
        $now = TehranClock::now()->utc();
        $changed = 0;
        foreach (DB::table('ad_entitlements')->whereIn('status', ['scheduled', 'active', 'paused'])->get() as $ent) {
            $ad = DB::table('ads')->where('id', (int) $ent->ad_id)->first();
            if ($ad === null) {
                continue;
            }
            $status = (string) $ent->status;
            $adStatus = (string) $ad->status;

            if ($status === 'scheduled') {
                if ($adStatus === 'active') { // M-T12: the ad activated → start (pin waits for a slot)
                    $next = $this->initialStatus((int) $ad->id, (string) $ent->kind, true);
                    if ($next === 'active') {
                        $ends = $this->refreshEnds($ent, $ad, $now);
                        $this->transition((int) $ent->id, $status, 'active', $now, $ends);
                        $changed++;
                    }
                } elseif (in_array($adStatus, ['expired', 'sold', 'deleted', 'suspended'], true)) {
                    $this->transition((int) $ent->id, $status, 'ended', $now); // M-T13
                    $changed++;
                }
            } elseif ($status === 'active') {
                if (in_array($adStatus, ['expired', 'sold', 'deleted', 'suspended'], true)) {
                    $this->transition((int) $ent->id, $status, 'ended', $now); // M-T13
                    $changed++;
                } elseif ($adStatus === 'pending_review') {
                    $this->transition((int) $ent->id, $status, 'paused', $now); // paused, not burned (M §3.3)
                    $changed++;
                } elseif ($ent->ends_at !== null && $now->greaterThan($ent->ends_at)) {
                    $this->transition((int) $ent->id, $status, 'ended', $now);
                    $changed++;
                }
            } elseif ($status === 'paused') {
                if ($adStatus === 'active') {
                    $this->transition((int) $ent->id, $status, 'active', $now);
                    $changed++;
                } elseif (in_array($adStatus, ['expired', 'sold', 'deleted', 'suspended'], true)) {
                    $this->transition((int) $ent->id, $status, 'ended', $now);
                    $changed++;
                }
            }
        }

        return $changed;
    }

    private function refreshEnds(object $ent, object $ad, object $now): ?object
    {
        if ((string) $ent->kind !== 'pin') {
            return $ent->ends_at;
        }
        $hours = max(1, (int) (json_decode((string) $ent->params, true)['hours'] ?? 24));

        return $now->copy()->addHours($hours);
    }

    private function transition(int $id, string $from, string $to, object $now, ?object $endsAt = null): void
    {
        $update = ['status' => $to, 'starts_at' => $to === 'active' ? $now : DB::raw('starts_at')];
        if ($endsAt !== null) {
            $update['ends_at'] = $endsAt;
        }
        DB::table('ad_entitlements')->where('id', $id)->update($update);
        if ($to === 'ended') {
            AuditLogger::record('entitlement.ended', meta: ['entitlement_id' => $id, 'reason' => 'ad_'.$from]);
        }
    }

    /** M §7.2 — the read side for G/H. The PUBLIC surface is badges/pinned ONLY. */
    /**
     * @param  list<int>  $adIds
     * @return array<int, array{badges: list<string>, pinned: bool}>
     */
    public static function publicForAds(array $adIds): array
    {
        if ($adIds === []) {
            return [];
        }
        $now = TehranClock::now()->utc();
        $rows = DB::table('ad_entitlements')->whereIn('ad_id', $adIds)
            ->whereIn('status', ['active'])
            ->whereIn('kind', ['green_badge', 'pin'])
            ->where(function ($q) use ($now): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', $now);
            })
            ->whereNotNull('starts_at')->where('starts_at', '<=', $now)
            ->get();

        $out = [];
        foreach ($adIds as $id) {
            $out[(int) $id] = ['badges' => [], 'pinned' => false];
        }
        foreach ($rows as $row) {
            if ((string) $row->kind === 'green_badge') {
                $out[(int) $row->ad_id]['badges'][] = 'green';
            }
            if ((string) $row->kind === 'pin') {
                $out[(int) $row->ad_id]['pinned'] = true;
            }
        }

        return $out;
    }

    /** M-T23 — the admin grant needs a reason and logs critically. */
    public function grantAsAdmin(object $ad, string $kind, object $admin, string $reason): int
    {
        if (trim($reason) === '' || ! in_array($kind, self::KINDS, true)) {
            abort(422, __('packages.admin.kind_required')); // M-T23: without a reason → rejected
        }
        $now = TehranClock::now()->utc();
        $adActive = (string) $ad->status === 'active';
        $status = $this->initialStatus((int) $ad->id, $kind, $adActive);
        $ends = $kind === 'pin' && $adActive ? $now->copy()->addHours(24) : null;
        $id = DB::table('ad_entitlements')->insertGetId([
            'ad_id' => (int) $ad->id,
            'kind' => $kind,
            'params' => json_encode(['enabled' => true], JSON_UNESCAPED_UNICODE),
            'starts_at' => $adActive ? $now : null,
            'ends_at' => $ends,
            'status' => $status,
            'source_order_id' => null,
            'granted_by_admin_id' => (int) $admin->id,
        ]);
        AuditLogger::record('entitlement.granted_by_admin', meta: ['entitlement_id' => $id, 'ad_id' => (int) $ad->id, 'kind' => $kind, 'reason' => $reason]);

        return $id;
    }

    public function revokeAsAdmin(int $entitlementId, object $admin, string $reason): void
    {
        if (trim($reason) === '') {
            abort(422, __('packages.admin.reason_required'));
        }
        $affected = DB::table('ad_entitlements')->where('id', $entitlementId)
            ->where('status', '!=', 'ended')->update(['status' => 'ended', 'ends_at' => TehranClock::now()->utc()]);
        if ($affected > 0) {
            AuditLogger::record('entitlement.granted_by_admin', meta: ['entitlement_id' => $entitlementId, 'ad_id' => 0, 'kind' => 'revoke', 'reason' => $reason]);
        }
    }
}
