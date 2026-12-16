<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * C §10.1/§10.2 — the READ side of the ad admin surfaces. Module C never
 * imports the Ad model itself: it renders the objects this query returns
 * and mutates ONLY through AdAdminService (C-T23). Detail rows come via
 * withTrashed so a deleted ad stays visible in the panel until the purge
 * (module L) removes it.
 */
final class AdAdminQuery
{
    private function __construct() {}

    /**
     * The enum option lists of the ad form (US-ADM-01): module C renders
     * and validates them through this seam WITHOUT importing the Ads
     * models — the same C-T23 rule as the page reads.
     *
     * @return array{calendars: list<string>, conditions: list<string>, fuel_types: list<string>, gearboxes: list<string>, body_conditions: list<string>, sale_types: list<string>, price_types: list<string>}
     */
    public static function formEnums(): array
    {
        return [
            'calendars' => Ad::CALENDARS,
            'conditions' => Ad::CONDITIONS,
            'fuel_types' => Ad::FUEL_TYPES,
            'gearboxes' => Ad::GEARBOXES,
            'body_conditions' => Ad::BODY_CONDITIONS,
            'sale_types' => Ad::SALE_TYPES,
            'price_types' => Ad::PRICE_TYPES,
        ];
    }

    /** The C1 queue: ONLY pending_review + review_mode=manual, oldest first.
     *
     * @return Collection<int, Ad>
     */
    public static function queue(): Collection
    {
        return Ad::query()->where('status', Ad::STATUS_PENDING_REVIEW)
            ->where('review_mode', 'manual')
            ->orderBy('pending_since')
            ->limit(100)
            ->get();
    }

    /** The C2 list: every state (trashed included), the status filter + the id/title search.
     *
     * @return Collection<int, Ad>
     */
    public static function list(string $status, string $search): Collection
    {
        $query = Ad::query()->withTrashed()->orderByDesc('id');
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            if (ctype_digit($search)) {
                $query->whereKey((int) $search);
            } else {
                $query->where('title', 'like', '%'.$search.'%');
            }
        }

        return $query->limit(100)->get();
    }

    /** A single ad for the detail/edit pages — trashed included. */
    public static function findWithTrashed(int $id): object
    {
        return Ad::query()->withTrashed()->findOrFail($id);
    }

    /** A single ad for the review pages — trash excluded (a decided ad is not reviewable). */
    public static function find(int $id): object
    {
        return Ad::query()->findOrFail($id);
    }

    /** The ad's status history, newest first.
     *
     * @return Collection<int, \stdClass>
     */
    public static function history(int $adId): Collection
    {
        return DB::table('ad_status_history')->where('ad_id', $adId)->orderByDesc('id')->get();
    }

    /** The filter options for the C2 status dropdown.
     *
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            Ad::STATUS_DRAFT, Ad::STATUS_PENDING_REVIEW, Ad::STATUS_ACTIVE, Ad::STATUS_EXPIRED,
            Ad::STATUS_REJECTED, Ad::STATUS_SUSPENDED, Ad::STATUS_SOLD, Ad::STATUS_DELETED,
        ];
    }
}
