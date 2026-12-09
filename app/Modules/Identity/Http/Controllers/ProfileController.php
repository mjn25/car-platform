<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\ProfileBg;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\TextSanitize;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * B §6.B6 / §7 (US-B-06): view and update the own profile.
 *
 * - Editable: name (personal only), city_id, and for business accounts
 *   business_name + address; a VERIFIED account's changed business fields
 *   are flagged for admin re-review [assumption].
 * - Never editable from here (B-T28): phone, type, business_phone — the
 *   controller never reads those keys from the request.
 * - user.profile_updated carries FIELD NAMES only, never values (B-T30).
 */
final class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $isBusiness = $user->type !== User::TYPE_PERSONAL;

        return view('account.profile', [
            'user' => $user,
            'isBusiness' => $isBusiness,
            'profile' => $isBusiness
                ? DB::table('user_profiles')->where('user_id', $user->id)->first()
                : null,
            'types' => __('identity.registration.types'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isBusiness = $user->type !== User::TYPE_PERSONAL;

        $rules = ['city_id' => ['nullable', 'integer', 'min:1']];
        if ($isBusiness) {
            // DS-04 §19: the profile color comes from the fixed palette only
            // (the comparison is case-insensitive; storage is lowercase)
            $rules['profile_bg'] = $request->has('profile_bg')
                ? ['nullable', 'string', static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (trim((string) $value) !== '' && ! array_key_exists(strtolower(trim((string) $value)), ProfileBg::PALETTE)) {
                        $fail(__('identity.profile_bg.invalid'));
                    }
                }]
                : [];
            // required only when the key is actually being changed in this PUT;
            // an absent key keeps the stored value (partial update)
            $rules['business_name'] = $request->has('business_name')
                ? ['required', 'string', 'min:3', 'max:120']
                : [];
            $rules['address'] = ['nullable', 'string', 'max:300'];
            if (in_array($user->type, [User::TYPE_SHOWROOM, User::TYPE_DEALERSHIP], true)
                && $request->has('address')) {
                $rules['address'] = ['required', 'string', 'min:10', 'max:300'];
            }
        } else {
            $rules['name'] = ['nullable', 'string', 'min:2', 'max:80'];
        }

        $request->validate($rules);

        $changed = [];
        $reviewNeeded = false;

        DB::transaction(function () use ($request, $user, $isBusiness, &$changed, &$reviewNeeded): void {
            // partial-update semantics: an ABSENT key keeps the stored value
            $provided = static fn (string $key): bool => $request->has($key);
            $city = static function () use ($request, $provided): ?int {
                if (! $provided('city_id')) {
                    return null; // resolved per-row below
                }

                return $request->filled('city_id') ? (int) $request->input('city_id') : null;
            };

            if ($isBusiness) {
                $current = DB::table('user_profiles')->where('user_id', $user->id)->first();
                $currentCity = $current !== null && $current->city_id !== null ? (int) $current->city_id : null;

                if ($current === null) {
                    // a business row always exists (created at registration);
                    // an absent row is treated as an all-fields change
                    DB::table('user_profiles')->insert([
                        'user_id' => (int) $user->id,
                        'business_name' => (string) TextSanitize::text($request->input('business_name')),
                        'address' => TextSanitize::text($request->input('address')),
                        'profile_bg' => ProfileBg::normalize($request->input('profile_bg')),
                        'city_id' => $city(),
                        'business_phone' => null,
                        'updated_at' => now(),
                    ]);
                    $changed = ['business_name', 'address', 'profile_bg', 'city_id'];
                } else {
                    $businessName = $provided('business_name')
                        ? (string) TextSanitize::text($request->input('business_name'))
                        : $current->business_name;
                    $address = $provided('address')
                        ? TextSanitize::text($request->input('address'))
                        : $current->address;
                    $profileBg = $provided('profile_bg')
                        ? ProfileBg::normalize($request->input('profile_bg'))
                        : $current->profile_bg;
                    $cityId = $provided('city_id') ? $city() : $currentCity;

                    if ($current->business_name !== $businessName) {
                        $changed[] = 'business_name';
                    }
                    if ($current->address !== $address) {
                        $changed[] = 'address';
                    }
                    if ($current->profile_bg !== $profileBg) {
                        $changed[] = 'profile_bg';
                    }
                    if ($currentCity !== $cityId) {
                        $changed[] = 'city_id';
                    }

                    if ($changed !== []) {
                        DB::table('user_profiles')->where('user_id', $user->id)->update([
                            'business_name' => $businessName,
                            'address' => $address,
                            'profile_bg' => $profileBg,
                            'city_id' => $cityId,
                            'updated_at' => now(),
                        ]);

                        // B §6.B6 [assumption]: verified business fields need re-review
                        $reviewNeeded = $user->verification_status === 'verified'
                            && (in_array('business_name', $changed, true) || in_array('address', $changed, true));
                    }
                }
            } else {
                $currentCity = $user->city_id !== null ? (int) $user->city_id : null;
                $name = $provided('name')
                    ? TextSanitize::text($request->input('name'))
                    : $user->name;
                $cityId = $provided('city_id') ? $city() : $currentCity;

                if ($user->name !== $name) {
                    $changed[] = 'name';
                }
                if ($currentCity !== $cityId) {
                    $changed[] = 'city_id';
                }

                if ($changed !== []) {
                    DB::table('users')->where('id', $user->id)->update([
                        'name' => $name,
                        'city_id' => $cityId,
                        'updated_at' => now(),
                    ]);
                }
            }

            if ($changed !== []) {
                AuditLogger::record(
                    'user.profile_updated',
                    Actor::user((int) $user->id),
                    Subject::make('user', (int) $user->id),
                    ['fields' => implode(',', $changed), 'review_needed' => $reviewNeeded],
                    false
                );
            }
        });

        return redirect()->route('account.profile.form')->with('status', __('identity.profile.updated'));
    }
}
