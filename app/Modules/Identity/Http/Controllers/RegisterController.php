<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Normalizer;
use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\AcceptanceRecorder;
use App\Modules\Identity\Support\AuthFlow;
use App\Modules\Identity\Support\LoginUser;
use App\Modules\Identity\Support\TermsSubmission;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/**
 * B §5/§6.B1 (flow B1-a): completing registration after a verified phone.
 *
 * - Access requires the reg.phone_verified session key (10 min); the phone
 *   itself comes from the session, never from the form.
 * - User + business profile + one acceptance row per pending document are
 *   written in ONE transaction: any failure rolls everything back (B-T22).
 * - The posted terms versions must match the current pending set exactly;
 *   otherwise the submission is rejected and the fresh form is shown (B-T20).
 */
final class RegisterController extends Controller
{
    public function showComplete(Request $request): View|RedirectResponse
    {
        if (AuthFlow::verifiedPhone($request->session()) === null) {
            return redirect()->route('login')->with('error', __('identity.flow.resend_needed'));
        }

        return view('auth.register-complete', [
            'pending' => TermsService::pendingFor(0),
            'types' => __('identity.registration.types'),
        ]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $phone = AuthFlow::verifiedPhone($request->session());
        if ($phone === null) {
            return redirect()->route('login')->with('error', __('identity.flow.resend_needed'));
        }

        $pendingDocs = TermsService::pendingFor(0)->all();

        $validator = Validator::make($request->all(), $this->rules($pendingDocs, (string) $request->input('type')));
        if ($validator->fails()) {
            return redirect()->route('register.complete.form')->withErrors($validator)->withInput();
        }

        // B-T20: the versions the user saw must still be the current ones
        if (! TermsSubmission::match($request, $pendingDocs)) {
            return redirect()->route('register.complete.form')->with('error', __('identity.registration.version_changed'));
        }

        $type = (string) $request->input('type');

        try {
            $user = $this->register($request, $phone, $type);
        } catch (QueryException|RuntimeException) {
            // duplicate phone (registration race) or any in-transaction failure:
            // the transaction rolled back — no user, no profile, no acceptance (B-T22)
            return redirect()->route('register.complete.form')->with('error', __('identity.registration.create_failed'));
        }

        AuthFlow::forgetVerifiedPhone($request->session());
        LoginUser::at($request, $user);

        // /account/profile arrives with US-B-06; the welcome page is interim
        return redirect('/')->with('status', __('identity.registration.welcome'));
    }

    /**
     * B §6.B1: field rules per account type.
     *
     * - name: optional (2-80), personal only — business types ignore it.
     * - business_name (3-120) + city_id: required for every business type;
     *   address (10-300) required only for showroom/dealership.
     * - both consents are explicit checkboxes.
     *
     * @param  array<int, object>  $pendingDocs  current terms docs (Core module)
     * @return array<string, list<string>>
     */
    private function rules(array $pendingDocs, string $typeInput): array
    {
        $rules = [
            'type' => ['required', 'string', Rule::in(User::TYPES)],
            'accept_terms' => [Rule::requiredIf($pendingDocs !== []), 'accepted'],
            'accept_privacy' => [Rule::requiredIf($pendingDocs !== []), 'accepted'],
        ];

        if ($pendingDocs !== []) {
            $size = (string) count($pendingDocs);
            $rules['terms_doc_ids'] = ['required', 'array', 'size:'.$size];
            $rules['terms_version_ids'] = ['required', 'array', 'size:'.$size];
            $rules['terms_sha256s'] = ['required', 'array', 'size:'.$size];
        }

        if ($typeInput === User::TYPE_PERSONAL) {
            $rules['name'] = ['nullable', 'string', 'min:2', 'max:80'];
            $rules['city_id'] = ['nullable', 'integer', 'min:1'];
        } else {
            $rules['business_name'] = ['required', 'string', 'min:3', 'max:120'];
            $rules['address'] = ['nullable', 'string', 'max:300'];
            if (in_array($typeInput, [User::TYPE_SHOWROOM, User::TYPE_DEALERSHIP], true)) {
                $rules['address'] = ['required', 'string', 'min:10', 'max:300'];
            }
            $rules['city_id'] = ['required', 'integer', 'min:1'];
        }

        return $rules;
    }

    private function register(Request $request, string $phone, string $type): User
    {
        $isBusiness = $type !== User::TYPE_PERSONAL;

        return DB::transaction(function () use ($request, $phone, $type, $isBusiness): User {
            // re-read the pending set inside the transaction: a version
            // published during this request aborts everything, never stores
            // an acceptance for a text the user did not see
            $pendingDocs = TermsService::pendingFor(0)->all();
            if (! TermsSubmission::match($request, $pendingDocs)) {
                throw new RuntimeException(__('identity.registration.version_changed'));
            }

            $user = User::create([
                'name' => $isBusiness ? null : $this->sanitize($request->input('name')),
                'phone' => $phone,
                'phone_verified_at' => Carbon::now('UTC'),
                'type' => $type,
                'status' => User::STATUS_ACTIVE,
                'city_id' => $request->filled('city_id') ? (int) $request->input('city_id') : null,
            ]);

            if ($isBusiness) {
                DB::table('user_profiles')->insert([
                    'user_id' => (int) $user->id,
                    'business_name' => (string) $this->sanitize($request->input('business_name')),
                    'address' => $this->sanitize($request->input('address')),
                    'city_id' => (int) $request->input('city_id'),
                    'business_phone' => null, // written by module C (admin) only
                    'updated_at' => now(),
                ]);
            }

            AcceptanceRecorder::record($request, $user, $pendingDocs);

            AuditLogger::record(
                'user.registered',
                Actor::user((int) $user->id),
                Subject::make('user', (int) $user->id),
                ['type' => $type],
                true
            );

            return $user;
        });
    }

    /**
     * B §6.B1 step 2: normalize the text, strip HTML and control characters.
     */
    private function sanitize(mixed $value): ?string
    {
        $s = is_string($value) ? $value : '';
        $s = Normalizer::letters(strip_tags($s));
        $s = preg_replace('/[\x00-\x1F\x7F]/u', '', $s) ?? '';
        $s = trim(Normalizer::whitespace($s));

        return $s === '' ? null : $s;
    }
}
