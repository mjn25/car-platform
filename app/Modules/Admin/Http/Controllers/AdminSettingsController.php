<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\Reauth;
use App\Modules\Core\Support\Settings\SettingRegistry;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * C §10.12 (C9): site settings. The page renders the registry grouped by
 * A §4 groups with the Persian labels of lang/fa/settings.php; saving goes
 * EXCLUSIVELY through Settings::set (reason >= 10 chars, min/max, history,
 * critical audit). Keys flagged requires_second_confirm additionally need
 * Re-auth + an explicit confirmation checkbox (C-T25). settings.view sees
 * the page; settings.edit (★ owner) saves.
 */
final class AdminSettingsController extends Controller
{
    public function index(): View
    {
        $labels = trans('settings.keys');

        $groups = [];
        foreach (SettingRegistry::GROUPS as $group) {
            foreach (SettingRegistry::keys() as $key) {
                $definition = SettingRegistry::definition($key);
                if ($definition['group'] !== $group) {
                    continue;
                }
                $groups[$group][] = [
                    'key' => $key,
                    'field' => str_replace('.', '_', $key),
                    'definition' => $definition,
                    'value' => Settings::get($key),
                    'label' => $labels[$key]['label'] ?? $key,
                    'description' => $labels[$key]['description'] ?? '',
                    'effect' => $labels[$key]['effect'] ?? null,
                ];
            }
        }

        return view('admin.settings', [
            'groups' => $groups,
            'groupTitles' => trans('settings.groups'),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $actor = $this->admin($request);
        $reason = trim((string) $request->input('reason'));

        if (mb_strlen($reason) < Settings::REASON_MIN_CHARS) {
            return back()->with('error', __('admin.settings.reason_required'));
        }

        // collect submitted values (form fields use underscores for dots)
        $submitted = [];
        foreach (SettingRegistry::keys() as $key) {
            $field = str_replace('.', '_', $key);
            if (! $request->has($field)) {
                continue;
            }
            $definition = SettingRegistry::definition($key);
            $raw = (string) $request->input($field);

            $value = match ($definition['type']) {
                'bool' => in_array($raw, ['1', 'true', 'on'], true),
                'json' => self::decodeJson($raw),
                default => $raw,
            };
            if ($value === null) {
                return back()->with('error', __('admin.settings.invalid_json', ['key' => $key]));
            }

            // unchanged values must not produce history rows
            if ($value != Settings::get($key)) {
                $submitted[$key] = $value;
            }
        }

        if ($submitted === []) {
            return redirect()->route('admin.settings')->with('status', __('admin.settings.nothing_changed'));
        }

        // sensitive keys need Re-auth + explicit confirmation on top of the reason
        $touchesSensitive = collect($submitted)
            ->contains(fn (mixed $value, string $key): bool => SettingRegistry::definition($key)['requires_second_confirm']);
        $confirmed = $request->input('second_confirm') === '1';
        if ($touchesSensitive && (! $confirmed || ! Reauth::passes($request, $actor))) {
            return back()->with('error', __('admin.settings.second_confirm_required'));
        }

        $errors = [];
        foreach ($submitted as $key => $value) {
            try {
                Settings::set($key, $value, (int) $actor->id, $reason, true);
            } catch (RuntimeException $e) {
                $errors[] = $key.': '.$e->getMessage();
            }
        }

        if ($errors !== []) {
            return back()->with('error', __('admin.settings.partial_errors').' '.implode(' | ', $errors));
        }

        return redirect()->route('admin.settings')->with('status', __('admin.settings.saved'));
    }

    /** Per-key change history (old/new/who/reason), newest first. */
    public function history(Request $request): View
    {
        $key = (string) $request->query('key', '');
        if (! SettingRegistry::has($key)) {
            abort(404);
        }

        $rows = DB::table('settings_history')
            ->where('key', $key)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('admin.settings-history', [
            'key' => $key,
            'rows' => $rows,
        ]);
    }

    /** @return array<string, mixed>|null */
    private static function decodeJson(string $raw): ?array
    {
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function admin(Request $request): Admin
    {
        $admin = $request->attributes->get('admin');
        \assert($admin instanceof Admin);

        return $admin;
    }
}
