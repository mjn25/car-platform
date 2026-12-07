<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Contracts\AdCounter;
use App\Modules\Ads\Contracts\AdDraftData;
use App\Modules\Ads\Contracts\LimitResult;
use App\Modules\Ads\Contracts\ModerationDecision;
use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Support\Normalizer;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use App\Modules\Packages\Contracts\LimitResolver;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Module F — the real moderation gate (E §3 contract, §7.2 violations,
 * §6.2.1 auto evaluation). Content violations are HARD field errors, the
 * ceilings are hard but NOT a rejection (the ad stays draft with a retry
 * time), and the auto evaluation approves the normal ad but sends the
 * suspicious one to the manual queue with a rule code. Word lists come
 * from config/ads.php; every public message comes from lang/fa/ads.php.
 */
final class RealModerationGate implements ModerationGate
{
    public function __construct(private readonly AdCounter $counter) {}

    /** @return array<string, string> [ViolationCode => public message] */
    public function contentViolations(AdDraftData $d): array
    {
        $violations = [];
        $latin = Normalizer::digits($d->description);
        $raw = $d->description;

        if ($this->looksLikePhone($latin)) {
            $violations['PHONE_IN_TEXT'] = __('ads.violations.phone_in_text');
        }
        if ($this->looksLikeUrl($latin)) {
            $violations['URL_IN_TEXT'] = __('ads.violations.url_in_text');
        }
        if (preg_match('/@[A-Za-z0-9_.\-]{3,}/u', $raw) === 1 || $this->containsAny($raw, (array) config('ads.content.social_words'))) {
            $violations['SOCIAL_HANDLE'] = __('ads.violations.social_handle');
        }
        if ($this->containsAny($raw, (array) config('ads.content.promo_words'))) {
            $violations['PROMO_TEXT'] = __('ads.violations.promo_text');
        }
        if ($this->persianPercent($raw) < max(0, (int) Settings::get('ads.description.min_persian_percent'))) {
            $violations['NOT_PERSIAN'] = __('ads.violations.not_persian');
        }
        if ($this->hasRepeats($raw)) {
            $violations['REPEATED_CHARS'] = __('ads.violations.repeated_chars');
        }
        if ($this->containsAny($raw, (array) config('ads.content.profanity'))) {
            $violations['PROFANITY'] = __('ads.violations.profanity');
        }

        return $violations;
    }

    public function checkLimits(object $user, ?object $ad, string $action): LimitResult
    {
        // M §7.1: the ceilings ride the user's plan through LimitResolver —
        // F never reads M's tables. Personal users resolve to the global
        // settings inside the resolver, so their behaviour is unchanged.
        $limits = app(LimitResolver::class)->forUser($user);

        if ($this->counter->activeCount($user) >= $limits->maxActiveAds) {
            return LimitResult::exceeded(__('ads.limits.max_active', ['n' => $limits->maxActiveAds]));
        }

        if ($action === 'submit' && $ad !== null) {
            $sameCount = DB::table('ads')
                ->where('user_id', (int) $user->id)
                ->where('model_id', (int) $ad->model_id)
                ->where('status', Ad::STATUS_ACTIVE)
                ->whereNull('deleted_at')
                ->count();
            if ($sameCount >= $limits->maxSimilarSameModelYear) {
                return LimitResult::exceeded(__('ads.limits.same_model', ['n' => $limits->maxSimilarSameModelYear]));
            }

            $since = TehranClock::now()->startOfDay()->setTimezone('UTC');
            if ($this->counter->submittedSince($user, $since) >= $limits->maxSubmitPerDay) {
                $retryAt = TehranClock::now()->addDay()->startOfDay()->setTimezone('UTC');

                return LimitResult::exceeded(__('ads.limits.submits_per_day', ['n' => $limits->maxSubmitPerDay]), $retryAt);
            }
        }

        return LimitResult::ok();
    }

    public function evaluate(object $ad): ModerationDecision
    {
        $twin = $this->duplicateTwin($ad);
        if ($twin !== null) {
            return ModerationDecision::review(
                'DUPLICATE_SUSPECTED',
                __('ads.review.duplicate_internal', ['twin' => $twin->id])
            );
        }

        if ($this->priceIsOutlier($ad)) {
            return ModerationDecision::review('PRICE_OUTLIER', __('ads.review.outlier_internal'));
        }

        return ModerationDecision::approve('AUTO_OK');
    }

    private function duplicateTwin(object $ad): ?object
    {
        try {
            return DB::table('ads')
                ->where('user_id', (int) $ad->user_id)
                ->where('model_id', (int) $ad->model_id)
                ->whereIn('status', [Ad::STATUS_ACTIVE, Ad::STATUS_PENDING_REVIEW])
                ->whereNull('deleted_at')
                ->where('id', '!=', (int) $ad->id)
                ->where('price', (int) $ad->price) // same owner + model + price = the same car relisted
                ->orderBy('id')
                ->first();
        } catch (Throwable) {
            return null;
        }
    }

    private function priceIsOutlier(object $ad): bool
    {
        if ((string) $ad->price_type !== 'fixed' || (int) $ad->price <= 0) {
            return false;
        }

        $minSample = max(2, (int) Settings::get('ads.review.outlier_min_sample'));
        $others = DB::table('ads')
            ->where('model_id', (int) $ad->model_id)
            ->where('status', Ad::STATUS_ACTIVE)
            ->whereNull('deleted_at')
            ->where('id', '!=', (int) $ad->id)
            ->where('price_type', 'fixed')
            ->where('price', '>', 0)
            ->orderBy('price')
            ->pluck('price');
        if ($others->count() < $minSample) {
            return false;
        }

        $values = $others->map(static fn ($p): float => (float) $p)->values()->all();
        $count = count($values);
        $median = $count % 2 === 1
            ? $values[intdiv($count, 2)]
            : ($values[intdiv($count, 2) - 1] + $values[intdiv($count, 2)]) / 2;

        $percent = max(10, min(99, (int) Settings::get('ads.review.price_outlier_percent')));
        $low = $median * (100 - $percent) / 100;
        $high = $median * (100 + $percent) / 100;

        return (float) $ad->price < $low || (float) $ad->price > $high;
    }

    private function looksLikePhone(string $latin): bool
    {
        return preg_match('/(?:\+?98[\s._-]{0,2}|0)\s*9\d{2}[\s._-]{0,3}\d{3}[\s._-]{0,3}\d{3,4}\b/u', $latin) === 1
            || preg_match('/\b0\d{2,3}[\s._-]{0,3}\d{7,8}\b/u', $latin) === 1;
    }

    private function looksLikeUrl(string $latin): bool
    {
        if (preg_match('/(?:https?:\/\/|www\.)\S+/iu', $latin) === 1) {
            return true;
        }
        foreach ((array) config('ads.content.url_domains') as $domain) {
            if (preg_match('/[a-z0-9][a-z0-9._-]{2,}\.'.preg_quote((string) $domain, '/').'\b/iu', $latin) === 1) {
                return true;
            }
        }

        return false;
    }

    /** @param  list<string>  $words */
    private function containsAny(string $haystack, array $words): bool
    {
        foreach ($words as $word) {
            if (mb_stripos($haystack, (string) $word) !== false) {
                return true;
            }
        }

        return false;
    }

    private function persianPercent(string $text): int
    {
        $total = preg_match_all('/[\x{0600}-\x{06FF}A-Za-z]/u', $text);
        if ($total < 20) {
            return 100; // too short to judge — the length validator handles shortness
        }

        return (int) round(preg_match_all('/[\x{0600}-\x{06FF}]/u', $text) * 100 / $total);
    }

    private function hasRepeats(string $text): bool
    {
        if (preg_match('/(.)\1{10,}/u', $text) === 1) {
            return true;
        }

        $counts = [];
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            $word = preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower((string) $word)); // punctuation off, no literal Persian chars in code
            if ($word === '') {
                continue;
            }
            $counts[$word] = ($counts[$word] ?? 0) + 1;
            if ($counts[$word] >= 6) {
                return true;
            }
        }

        return false;
    }
}
