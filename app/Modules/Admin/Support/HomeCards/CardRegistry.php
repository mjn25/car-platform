<?php

namespace App\Modules\Admin\Support\HomeCards;

use App\Modules\Core\Support\Audit\AuditQuery;
use App\Modules\Core\Support\Audit\ChainStatus;
use App\Modules\Identity\Support\UserAdminQuery;
use Illuminate\Support\Facades\Cache;

/**
 * C §10.0 (C0): home-card data. Every number comes from the modules'
 * AdminQuery APIs behind a 60-second cache — module C never queries other
 * modules' tables directly. Cards for modules that do not exist yet (ads
 * review queue, comments, blog, reports) arrive with their own slices.
 */
final class CardRegistry
{
    public const CACHE_KEY = 'admin.home.cards.v1';

    public const CACHE_SECONDS = 60;

    /**
     * Raw card data, shared by all roles; the home view gates each card by
     * permission (server-side can()).
     *
     * @return array{registrations_today: int, otp_sent_24h: int, otp_cap_hourly: int, chain_status: string, security_events_24h: int}
     */
    public static function data(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, function (): array {
            $chain = ChainStatus::last();
            $otp = UserAdminQuery::otpStatusLast24h();

            return [
                'registrations_today' => UserAdminQuery::countRegisteredToday(),
                'otp_sent_24h' => $otp['sent_24h'],
                'otp_cap_hourly' => $otp['cap_hourly'],
                'chain_status' => $chain['status'] ?? 'unknown',
                'security_events_24h' => AuditQuery::countByEvents(
                    ['admin.login_failed', 'admin.2fa_failed', 'otp.locked', 'payment.verify_mismatch'], // M-T26
                    now()->subDay()
                ),
            ];
        });
    }
}
