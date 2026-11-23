<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.settings.title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.settings.title') }}</h1>
        <p><a href="{{ route('admin.home') }}">{{ __('admin.home.title') }}</a></p>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        {{-- C §10.12: one save form per group; the batch reason + the
             sensitive-key confirmation live at the bottom --}}
        @foreach ($groups as $group => $keys)
            @if (empty($keys)) @continue @endif
            <section>
                <h2>{{ $groupTitles[$group] ?? $group }}</h2>
                <table border="1">
                    <thead>
                    <tr>
                        <th>{{ __('admin.settings.column_key') }}</th>
                        <th>{{ __('admin.settings.column_current') }}</th>
                        <th>{{ __('admin.settings.column_default') }}</th>
                        <th>{{ __('admin.settings.column_bounds') }}</th>
                        <th>{{ __('admin.settings.column_new_value') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($keys as $item)
                        <tr>
                            <td>
                                <strong>{{ $item['label'] }}</strong><br>
                                <small><code>{{ $item['key'] }}</code> — {{ $item['description'] }}</small>
                                @if ($item['effect'] !== null)
                                    <br><small role="note" style="color: #a00">{{ __('admin.settings.effect_prefix') }} {{ $item['effect'] }}</small>
                                @endif
                                @if ($item['definition']['requires_second_confirm'])
                                    <br><small style="color: #a00">{{ __('admin.settings.sensitive_note') }}</small>
                                @endif
                            </td>
                            <td><code>{{ is_array($item['value']) ? json_encode($item['value'], JSON_UNESCAPED_UNICODE) : (($item['value'] === true) ? '1' : (($item['value'] === false) ? '0' : $item['value'])) }}</code></td>
                            <td><code>{{ is_array($item['definition']['default']) ? json_encode($item['definition']['default'], JSON_UNESCAPED_UNICODE) : (($item['definition']['default'] === true) ? '1' : (($item['definition']['default'] === false) ? '0' : $item['definition']['default'])) }}</code></td>
                            <td>
                                @if ($item['definition']['min'] !== null || $item['definition']['max'] !== null)
                                    {{ __('admin.settings.bounds', ['min' => $item['definition']['min'] ?? '—', 'max' => $item['definition']['max'] ?? '—']) }}
                                @else
                                    —
                                @endif
                                @if ($item['definition']['enum'] !== null)
                                    <br><small>{{ implode(' | ', $item['definition']['enum']) }}</small>
                                @endif
                            </td>
                            <td>
                                @if ($item['definition']['type'] === 'bool')
                                    <input type="hidden" name="{{ $item['field'] }}" value="0">
                                    <label><input type="checkbox" name="{{ $item['field'] }}" value="1" @if ($item['value'] === true) checked @endif> 1</label>
                                @elseif ($item['definition']['type'] === 'json')
                                    <textarea name="{{ $item['field'] }}" rows="2" cols="30">{{ json_encode($item['value'], JSON_UNESCAPED_UNICODE) }}</textarea>
                                @elseif ($item['definition']['type'] === 'enum')
                                    <select name="{{ $item['field'] }}">
                                        @foreach ($item['definition']['enum'] as $option)
                                            <option value="{{ $option }}" @if ($item['value'] === $option) selected @endif>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input name="{{ $item['field'] }}" type="text" value="{{ $item['value'] }}">
                                @endif
                                <br><small><a href="{{ route('admin.settings.history', ['key' => $item['key']]) }}">{{ __('admin.settings.history_link') }}</a></small>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
        @endforeach

        <form method="POST" action="{{ route('admin.settings.save') }}">
            @csrf
            <label>{{ __('admin.settings.second_confirm_label') }}
                <input type="checkbox" name="second_confirm" value="1">
            </label>
            <label>{{ __('admin.account.reauth_label') }}
                <input type="password" name="current_password" autocomplete="current-password">
            </label>
            <label>{{ __('admin.management.reason_label') }}
                <input type="text" name="reason" required>
            </label>
            <button type="submit">{{ __('admin.settings.save_button') }}</button>
        </form>
    </main>
</body>
</html>
