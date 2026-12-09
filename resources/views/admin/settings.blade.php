@extends('layouts.admin')

@section('title', __('admin.settings.title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.home') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.home.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.settings.title') }}</h1>
    </header>
@endsection

@section('content')
    {{-- C §10.12: one save form; the batch reason + the sensitive-key
        confirmation live at the bottom. Every field name/type contract stays --}}
    <div class="page-enter px-4 pt-4 pb-10">
        @if (session('status'))
            <p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
        @endif

        @foreach ($groups as $group => $keys)
            @if (empty($keys)) @continue @endif
            <x-section-title class="mt-4" :title="$groupTitles[$group] ?? $group"/>
            <div class="overflow-x-auto rounded-2xl bg-paper shadow-card">
                <table class="w-full min-w-[760px] text-[12.5px]">
                    <thead>
                    <tr class="bg-field text-[11.5px] text-sub">
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.settings.column_key') }}</th>
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.settings.column_current') }}</th>
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.settings.column_default') }}</th>
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.settings.column_bounds') }}</th>
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.settings.column_new_value') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($keys as $item)
                        <tr class="border-t border-line/60 align-top">
                            <td class="px-3 py-2.5">
                                <strong>{{ $item['label'] }}</strong><br>
                                <small class="text-[11px] text-sub"><code>{{ $item['key'] }}</code> — {{ $item['description'] }}</small>
                                @if ($item['effect'] !== null)
                                    <br><small role="note" class="text-[11px] text-brand">{{ __('admin.settings.effect_prefix') }} {{ $item['effect'] }}</small>
                                @endif
                                @if ($item['definition']['requires_second_confirm'])
                                    <br><small class="text-[11px] text-brand">{{ __('admin.settings.sensitive_note') }}</small>
                                @endif
                            </td>
                            <td class="px-3 py-2.5"><code class="text-[11px] text-sub">{{ is_array($item['value']) ? json_encode($item['value'], JSON_UNESCAPED_UNICODE) : (($item['value'] === true) ? '1' : (($item['value'] === false) ? '0' : $item['value'])) }}</code></td>
                            <td class="px-3 py-2.5"><code class="text-[11px] text-sub">{{ is_array($item['definition']['default']) ? json_encode($item['definition']['default'], JSON_UNESCAPED_UNICODE) : (($item['definition']['default'] === true) ? '1' : (($item['definition']['default'] === false) ? '0' : $item['definition']['default'])) }}</code></td>
                            <td class="px-3 py-2.5 tnum">
                                @if ($item['definition']['min'] !== null || $item['definition']['max'] !== null)
                                    {{ __('admin.settings.bounds', ['min' => $item['definition']['min'] ?? '—', 'max' => $item['definition']['max'] ?? '—']) }}
                                @else
                                    —
                                @endif
                                @if ($item['definition']['enum'] !== null)
                                    <br><small class="text-[11px] text-sub">{{ implode(' | ', $item['definition']['enum']) }}</small>
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                @if ($item['definition']['type'] === 'bool')
                                    <input type="hidden" name="{{ $item['field'] }}" value="0">
                                    <label class="flex items-center gap-2"><input type="checkbox" name="{{ $item['field'] }}" value="1" @if ($item['value'] === true) checked @endif class="size-4 accent-[#111111]"> 1</label>
                                @elseif ($item['definition']['type'] === 'json')
                                    <textarea name="{{ $item['field'] }}" rows="2" cols="30" class="w-full rounded-md2 border-2 border-transparent bg-field p-2 text-[12px] text-ink outline-none focus:border-ink">{{ json_encode($item['value'], JSON_UNESCAPED_UNICODE) }}</textarea>
                                @elseif ($item['definition']['type'] === 'enum')
                                    <select name="{{ $item['field'] }}" class="h-9 w-full rounded-md2 border-2 border-transparent bg-field px-2 text-[12.5px] text-ink outline-none focus:border-ink">
                                        @foreach ($item['definition']['enum'] as $option)
                                            <option value="{{ $option }}" @if ($item['value'] === $option) selected @endif>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input name="{{ $item['field'] }}" type="text" value="{{ $item['value'] }}" class="h-9 w-full rounded-md2 border-2 border-transparent bg-field px-2 text-[12.5px] text-ink outline-none focus:border-ink">
                                @endif
                                <br><small><a href="{{ route('admin.settings.history', ['key' => $item['key']]) }}" class="text-[11px] text-brand">{{ __('admin.settings.history_link') }}</a></small>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach

        <form method="POST" action="{{ route('admin.settings.save') }}" class="mt-6 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            @csrf
            <div class="flex items-center justify-between gap-3 py-[9px]">
                <span class="text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.settings.second_confirm_label') }}</span>
                <input type="checkbox" name="second_confirm" value="1" class="size-4 accent-[#111111]">
            </div>
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.account.reauth_label') }}</p>
                <x-input2 name="current_password" type="password" autocomplete="current-password"/>
            </div>
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.management.reason_label') }}</p>
                <x-input2 name="reason" type="text" required/>
            </div>
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('admin.settings.save_button') }}</x-btn>
            </div>
        </form>
    </div>
@endsection
