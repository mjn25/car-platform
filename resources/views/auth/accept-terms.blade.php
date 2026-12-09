@extends('layouts.immersive')

@section('title', __('identity.auth.accept_title'))

@section('content')
    {{-- DS-08 §21 — the forced re-acceptance gate; the hidden version/sha
        inputs and both POST routes (accept + logout, B §5) stay
        byte-compatible --}}
    <div class="page-enter grid min-h-dvh place-items-center px-6 py-8">
        <div class="w-full max-w-[360px]">
            <div class="mb-6 grid place-items-center"><x-prozone-logo/></div>

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <h1 class="py-[9px] text-[15px] font-bold">{{ __('identity.auth.accept_heading') }}</h1>
                <p class="pb-1 text-[12.5px] leading-6 text-dim">{{ __('identity.auth.accept_intro') }}</p>

                @if (session('error'))
                    <p role="alert" class="mx-0 my-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
                @endif

                <form method="POST" action="{{ route('terms.accept') }}">
                    @csrf
                    @foreach ($pendingDocs as $doc)
                        <section class="py-[9px]">
                            <h2 class="mb-1.5 text-[13px] font-bold leading-6 text-ink">
                                {{ $doc->title }} — {{ __('identity.auth.version_of', ['version' => $doc->version]) }}
                            </h2>
                            <div class="max-h-80 overflow-y-auto whitespace-pre-wrap rounded-xl bg-field p-3 text-[12.5px] leading-6 text-ink thin-scroll">{{ $doc->body }}</div>
                            <input type="hidden" name="terms_doc_ids[]" value="{{ $doc->id }}">
                            <input type="hidden" name="terms_version_ids[]" value="{{ $doc->version }}">
                            <input type="hidden" name="terms_sha256s[]" value="{{ $doc->body_sha256 }}">
                        </section>
                    @endforeach

                    <div class="py-[9px]">
                        <x-check name="accept_terms">{{ __('identity.auth.accept_checkbox') }}</x-check>
                    </div>

                    <div class="py-[9px]">
                        <x-btn type="submit" size="md" class="w-full">{{ __('identity.auth.accept_submit') }}</x-btn>
                    </div>
                </form>

                <div class="my-1 h-px bg-line/60"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <div class="py-[9px]">
                        <x-btn type="submit" variant="secondary" size="md" class="w-full">{{ __('identity.auth.logout_submit') }}</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
