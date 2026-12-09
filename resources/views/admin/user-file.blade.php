@extends('layouts.admin')

@section('title', __('admin.users.file_title', ['id' => $user->publicId]))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.users') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.users.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold tnum">{{ __('admin.users.file_title', ['id' => $user->publicId]) }}</h1>
        <a href="{{ route('admin.users.timeline', $user->publicId) }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full bg-field text-sub" title="{{ __('admin.users.timeline_link') }}">
            <x-icon name="FileText" class="size-5"/>
        </a>
    </header>
@endsection

@section('content')
    {{-- C-T17 masking + the reveal/timeline/notes contracts stay --}}
    <div class="page-enter px-4 pt-4 pb-10">
        @if (session('status'))
            <p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
        @endif

        <x-section-title class="mt-4" :title="__('admin.users.profile_title')"/>
        <div class="rounded-2xl bg-paper px-4 shadow-card">
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.users.column_name') }}</span>
                <span class="text-[12.5px] font-medium">{{ $user->name ?? '—' }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.users.business_name') }}</span>
                <span class="text-[12.5px] font-medium">{{ $user->businessName ?? '—' }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.users.business_address') }}</span>
                <span class="text-[12.5px] font-medium">{{ $user->businessAddress ?? '—' }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.users.column_phone') }}</span>
                <span class="text-[12.5px] font-medium tnum">{{ $maskedPhone }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.users.column_type') }}</span>
                <span class="text-[12.5px] font-medium">{{ __('identity.registration.types.'.$user->type.'.label') }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.users.column_status') }}</span>
                <span class="text-[12.5px] font-medium">{{ __('admin.users.status_'.$user->status) }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.users.verification') }}</span>
                <span class="text-[12.5px] font-medium">{{ $user->verificationStatus }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.users.column_last_login') }}</span>
                <span class="text-[12.5px] font-medium tnum">{{ $user->lastLoginAt === null ? '—' : \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($user->lastLoginAt)) }}</span>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.users.phone-reveal', $user->publicId) }}" class="mt-3">
            @csrf
            <x-btn type="submit" size="md" class="w-full">{{ __('admin.users.reveal_phone_button') }}</x-btn>
        </form>

        <x-section-title class="mt-6" :title="__('admin.users.acceptances_title')"/>
        <div class="overflow-x-auto rounded-2xl bg-paper shadow-card">
            <table class="w-full min-w-[420px] text-[12.5px]">
                <thead>
                <tr class="bg-field text-[11.5px] text-sub">
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.acceptance_type') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.acceptance_version') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.acceptance_hash') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.acceptance_time') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($acceptances as $a)
                    <tr class="border-t border-line/60">
                        <td class="px-3 py-2.5">{{ $a->type }}</td>
                        <td class="px-3 py-2.5 tnum">{{ $a->version }}</td>
                        <td class="px-3 py-2.5"><code class="text-[11px] text-sub">{{ substr($a->body_sha256, 0, 16) }}…</code></td>
                        <td class="px-3 py-2.5 tnum">{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($a->accepted_at)) }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line/60"><td colspan="4" class="px-3 py-4 text-center text-sub">{{ __('admin.users.acceptances_empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <x-section-title class="mt-6" :title="__('admin.users.sessions_title')"/>
        <div class="rounded-2xl bg-paper px-4 shadow-card">
            @forelse ($sessions as $s)
                <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5 last:border-b-0">
                    <span class="text-[12.5px] font-medium tnum">{{ substr((string) $s->id, 0, 8) }}</span>
                    <span class="text-[11.5px] text-sub tnum">{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::createFromTimestamp($s->last_activity)) }}</span>
                </div>
            @empty
                <p class="py-3 text-[12.5px] text-sub">{{ __('admin.users.sessions_empty') }}</p>
            @endforelse
        </div>

        <x-section-title class="mt-6" :title="__('admin.users.notes_title')"/>
        {{-- C §5.5: internal notes — admin-only, append-only --}}
        <div class="rounded-2xl bg-paper px-4 py-1 shadow-card">
            @forelse ($notes as $note)
                <div class="border-b border-line/60 py-2.5 last:border-b-0">
                    <p class="text-[11px] text-dim tnum">{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($note->created_at)) }} (#{{ $note->admin_id }})</p>
                    <p class="mt-0.5 text-[12.5px] leading-6">{{ $note->body }}</p>
                </div>
            @empty
                <p class="py-3 text-[12.5px] text-sub">{{ __('admin.users.notes_empty') }}</p>
            @endforelse
        </div>
        <form method="POST" action="{{ route('admin.users.notes', $user->publicId) }}" class="mt-3 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            @csrf
            <div class="py-[9px]">
                <x-textarea2 name="body" rows="3" maxlength="1000" required :placeholder="__('admin.users.note_placeholder')"/>
            </div>
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('admin.users.note_button') }}</x-btn>
            </div>
        </form>
    </div>
@endsection
