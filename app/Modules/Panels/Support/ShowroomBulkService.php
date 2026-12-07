<?php

namespace App\Modules\Panels\Support;

use App\Modules\Ads\Support\AdService;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Packages\Support\SubscriptionService;
use Illuminate\Support\Facades\Lang;
use RuntimeException;
use Throwable;

/**
 * J §4.2 — the showroom BULK operations. Each item is resolved OWNER-SCOPED
 * and acted on separately: a foreign or fake id fails alone without
 * killing the batch (J-T15), every success/failure goes through the
 * module-E service (which logs its own history row — J-T14), and a batch
 * bigger than `showroom.bulk_max` is rejected WHOLESALE before anything
 * happens (J-T12). Bulk delete additionally requires the typed confirm
 * word (checked by the controller against the lang file, J §4.2).
 */
final class ShowroomBulkService
{
    private function __construct() {}

    private const ACTIONS = ['bump', 'renew', 'mark-sold', 'delete'];

    /** @param  list<int|string>  $ids
     * @return array{ok: int, fail: int, results: list<array{id: int|string, ok: bool, message: string}>}
     */
    public static function run(string $action, object $user, array $ids): array
    {
        if (! in_array($action, self::ACTIONS, true)) {
            throw new RuntimeException((string) Lang::get('panel.bulk.unknown_action'));
        }

        $max = max(1, (int) Settings::get('showroom.bulk_max'));
        if (count($ids) > $max) {
            throw BulkTooManyException::withLimit($max);
        }

        // M §4.3: a business user always carries the trial plan — the manual
        // bump spends its ledger credit, so make sure it exists before the loop
        if ((string) $user->type !== 'personal') {
            app(SubscriptionService::class)->ensureTrial($user);
        }

        $results = [];
        foreach ($ids as $id) {
            $results[] = self::runOne($action, $user, $id);
        }

        $ok = count(array_filter($results, static fn (array $r): bool => $r['ok']));

        return ['ok' => $ok, 'fail' => count($results) - $ok, 'results' => $results];
    }

    /** @return array{id: int|string, ok: bool, message: string} */
    private static function runOne(string $action, object $user, int|string $id): array
    {
        if (! is_numeric($id)) {
            return ['id' => $id, 'ok' => false, 'message' => (string) Lang::get('panel.bulk.invalid_id')];
        }

        // owner-scoped resolution: a foreign or missing id is a per-item
        // miss — no 403/404 leak of other people's ads (J-T15)
        $ad = AdService::findOwned((int) $id, (int) $user->id);
        if ($ad === null) {
            return ['id' => (int) $id, 'ok' => false, 'message' => (string) Lang::get('panel.bulk.not_found')];
        }

        try {
            match ($action) {
                'bump' => AdService::bump($ad, (int) $user->id),
                'renew' => AdService::renew($ad, $user),
                'mark-sold' => AdService::markSold($ad, (int) $user->id),
                'delete' => AdService::delete($ad, (int) $user->id),
            };

            return ['id' => (int) $id, 'ok' => true, 'message' => (string) Lang::get('panel.bulk.done')];
        } catch (Throwable $e) {
            return ['id' => (int) $id, 'ok' => false, 'message' => (string) Lang::get('panel.bulk.failed')];
        }
    }
}
