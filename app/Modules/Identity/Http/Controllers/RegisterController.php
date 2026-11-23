<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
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
     * @param  array<int, object>  $pendingDocs  current terms docs (Core module)
     * @return array<string, list<string>>
     */
    private function rules(array $pendingDocs, string $typeInput): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::in(User::TYPES)],
            'city_id' => ['nullable', 'integer', 'min:1'],
            'info_commitment' => ['accepted'],
            'accept_terms' => [Rule::requiredIf($pendingDocs !== []), 'accepted'],
        ];

        if ($pendingDocs !== []) {
            $size = (string) count($pendingDocs);
            $rules['terms_doc_ids'] = ['required', 'array', 'size:'.$size];
            $rules['terms_version_ids'] = ['required', 'array', 'size:'.$size];
            $rules['terms_sha256s'] = ['required', 'array', 'size:'.$size];
        }

        // B §9: business accounts (showroom/dealership/broker) must complete
        // the office profile [required set: assumption]
        if (in_array($typeInput, [User::TYPE_SHOWROOM, User::TYPE_DEALERSHIP, User::TYPE_BROKER], true)) {
            $rules += [
                'name_en' => ['required', 'string', 'max:150'],
                'city_id' => ['required', 'integer', 'min:1'],
                'address' => ['required', 'string', 'max:500'],
                'postal_code' => ['required', 'digits:10'],
                'registered_date' => ['required', 'string', 'max:20'],
                'registration_number' => ['required', 'string', 'max:50'],
                'national_id' => ['required', 'digits_between:10,11'],
                'economic_code' => ['required', 'string', 'max:20'],
                'landline' => ['required', 'string', 'max:20'],
            ];
        }

        return $rules;
    }

    private function register(Request $request, string $phone, string $type): User
    {
        return DB::transaction(function () use ($request, $phone, $type): User {
            // re-read the pending set inside the transaction: a version
            // published during this request aborts everything, never stores
            // an acceptance for a text the user did not see
            $pendingDocs = TermsService::pendingFor(0)->all();
            if (! TermsSubmission::match($request, $pendingDocs)) {
                throw new RuntimeException(__('identity.registration.version_changed'));
            }

            $user = User::create([
                'name' => (string) $request->input('name'),
                'phone' => $phone,
                'phone_verified_at' => Carbon::now('UTC'),
                'type' => $type,
                'status' => User::STATUS_ACTIVE,
                'city_id' => $request->filled('city_id') ? (int) $request->input('city_id') : null,
            ]);

            if (in_array($type, [User::TYPE_SHOWROOM, User::TYPE_DEALERSHIP, User::TYPE_BROKER], true)) {
                DB::table('user_profiles')->insert([
                    'user_id' => (int) $user->id,
                    'name_en' => (string) $request->input('name_en'),
                    'city_id' => (int) $request->input('city_id'),
                    'address' => (string) $request->input('address'),
                    'postal_code' => (string) $request->input('postal_code'),
                    'registered_date' => (string) $request->input('registered_date'),
                    'registration_number' => (string) $request->input('registration_number'),
                    'national_id' => (string) $request->input('national_id'),
                    'economic_code' => (string) $request->input('economic_code'),
                    'landline' => (string) $request->input('landline'),
                    'created_at' => now(),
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
}
