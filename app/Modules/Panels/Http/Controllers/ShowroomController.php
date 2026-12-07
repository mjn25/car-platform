<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Support\AdHistoryQuery;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use App\Modules\Identity\Support\UserMessageService;
use App\Modules\Packages\Contracts\LimitResolver;
use App\Modules\Packages\Support\OrderQuery;
use App\Modules\Packages\Support\OrderService;
use App\Modules\Packages\Support\PaymentsDisabledException;
use App\Modules\Packages\Support\PlanCatalog;
use App\Modules\Packages\Support\SubscriptionQueryService;
use App\Modules\Packages\Support\SubscriptionService;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * J §4 — the showroom dashboard and the free-phase pages: the usage bar
 * against the trial ceiling [ASSUMPTION: ceiling from showroom.trial_max_active until module M delivers real plans], the status cards (pending /
 * rejected / expiring within `showroom.expiry_warning_days`), the plans
 * page (only `showroom_trial` is active, the rest , no purchase
 * while payments are off — J-T20) and the orders page.
 */
final class ShowroomController extends Controller
{
    public function index(Request $request): ViewContract
    {
        $user = $request->user();
        $counts = PanelHomeController::countsByStatus((array) AdHistoryQuery::forUser($user)
            ->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all());

        $active = $counts['active'];
        // M §7.1: the ceiling rides the user's plan (trial by default) through LimitResolver
        app(SubscriptionService::class)->ensureTrial($user);
        $limits = app(LimitResolver::class)->forUser($user);
        $ceiling = $limits->maxActiveAds;
        $warningDays = max(1, (int) Settings::get('showroom.expiry_warning_days'));

        $expiringSoon = DB::table('ads')->where('user_id', (int) $user->id)
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', TehranClock::now()->addDays($warningDays)->utc())
            ->count();

        return view('showroom.home', [
            'active' => $active,
            'ceiling' => $ceiling,
            'pending' => $counts['pending_review'],
            'rejected' => $counts['rejected'],
            'expiringSoon' => (int) $expiringSoon,
            'warningDays' => $warningDays,
            'submittedToday' => $this->submittedToday($user),
            'unreadMessages' => UserMessageService::unreadCount($user),
        ]);
    }

    /**  — submits that happened today, counted from the ads themselves. */
    private function submittedToday(object $user): int
    {
        return (int) DB::table('ads')->where('user_id', (int) $user->id)
            ->whereNotNull('first_submitted_at')
            ->where('first_submitted_at', '>=', TehranClock::now()->utc()->startOfDay())
            ->count();
    }

    public function create(): RedirectResponse
    {
        // J §5: the ad WRITE path is one — the showroom just enters it
        return redirect()->route('panel.ads.create');
    }

    public function stats(): ViewContract
    {
        return view('showroom.stats'); // module N will fill this page
    }

    public function plans(Request $request): ViewContract
    {
        $user = $request->user();
        app(SubscriptionService::class)->ensureTrial($user);
        $current = app(SubscriptionQueryService::class)->current($user);

        return view('showroom.plans', [
            'paymentsEnabled' => (bool) Settings::get('payments.enabled'),
            'plans' => PlanCatalog::subscriptionPlans(),
            'features' => collect($current !== null ? PlanCatalog::features((int) $current->plan_id) : []),
            'currentPlanId' => $current !== null ? (int) $current->plan_id : null,
        ]);
    }

    public function orders(): ViewContract
    {
        return view('showroom.orders', [
            'orders' => OrderQuery::forUser(request()->user()),
        ]);
    }

    /** M §8 — POST /showroom/plans/{plan}/subscribe: the order rides the plan code only. */
    public function subscribe(Request $request, string $plan, OrderService $orders): RedirectResponse
    {
        try {
            $order = $orders->createSubscriptionOrder($request->user(), $plan, (string) $request->input('idempotency_key') ?: null);
            $init = $orders->sendToGateway($order);
        } catch (PaymentsDisabledException $e) {
            return back()->with('error', $e->getMessage()); // M-T03
        }

        return redirect()->to($init['redirect_url']);
    }

    public function profile(): RedirectResponse
    {
        // §4.6: the business profile IS the B profile for now
        return redirect()->route('account.profile.form');
    }
}
