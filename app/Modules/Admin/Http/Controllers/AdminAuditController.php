<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Core\Support\Audit\AuditQuery;
use App\Modules\Core\Support\Audit\ChainStatus;
use App\Modules\Core\Support\Audit\EventCatalog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * C §10.14 (C11): audit log viewer — owner only (audit.view). READ-ONLY by
 * design: no edit/delete route exists at all, PUT/DELETE answer 405
 * (C-T27). Filters (event, actor, subject, range, request_id) go through
 * Core's AuditQuery; times display Jalali + UTC; the chain-status banner
 * shows the last audit:verify result. IP/UA are NOT displayed (C §8.3/§11).
 */
final class AdminAuditController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): View
    {
        $filters = [
            'event' => $this->stringParam($request, 'event'),
            'actor_type' => $this->stringParam($request, 'actor_type'),
            'actor_id' => $this->numericParam($request, 'actor_id'),
            'subject_type' => $this->stringParam($request, 'subject_type'),
            'subject_id' => $this->numericParam($request, 'subject_id'),
            'request_id' => $this->stringParam($request, 'request_id'),
            'from' => $this->dateParam($request, 'from'),
            'to' => $this->dateParam($request, 'to'),
        ];

        $page = max(1, (int) $request->query('page', '1'));
        $rows = AuditQuery::latest($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $total = AuditQuery::count($filters);

        return view('admin.audit', [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'perPage' => self::PER_PAGE,
            'pages' => (int) max(1, ceil($total / self::PER_PAGE)),
            'filters' => $filters,
            'events' => array_keys(EventCatalog::EVENTS),
            'chain' => ChainStatus::last(),
        ]);
    }

    private function stringParam(Request $request, string $key): ?string
    {
        $value = trim((string) $request->query($key, ''));

        return $value !== '' ? $value : null;
    }

    private function numericParam(Request $request, string $key): ?int
    {
        $value = (string) $request->query($key, '');

        return preg_match('/^\d+$/', $value) === 1 ? (int) $value : null;
    }

    /** Range inputs are UTC (Y-m-d H:i); invalid input is silently ignored. */
    private function dateParam(Request $request, string $key): ?Carbon
    {
        $value = trim((string) $request->query($key, ''));
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d H:i', $value, 'UTC') ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
