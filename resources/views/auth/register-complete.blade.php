@extends('layouts.immersive')

@section('title', __('identity.auth.register_title'))

@section('content')
    {{-- DS-08 §21 — the B §6 registration form on the DS card; every field
        name, the hidden terms id/version/sha inputs and the type option
        shape stay intact for the B contracts --}}
    <div class="page-enter grid min-h-dvh place-items-center px-6 py-8">
        <div class="w-full max-w-[360px]">
            <div class="mb-6 grid place-items-center"><x-prozone-logo/></div>

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <h1 class="py-[9px] text-[15px] font-bold">{{ __('identity.auth.register_heading') }}</h1>
                <p class="pb-1 text-[12.5px] leading-6 text-dim">{{ __('identity.auth.register_intro') }}</p>

                @if (session('error'))
                    <p role="alert" class="mx-0 my-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
                @endif

                <form method="POST" action="{{ route('register.complete') }}">
                    @csrf
                    <div class="py-[9px]">
                        <label for="name" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('identity.auth.name_label') }}</label>
                        <x-input2 name="name" :value="old('name')"/>
                    </div>

                    <div class="py-[9px]">
                        <label for="type" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('identity.auth.type_label') }}</label>
                        <select id="type" name="type" required
                                class="h-[42px] w-full appearance-none rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none transition-colors focus:border-ink">
                            @foreach ($types as $value => $type)
                                <option value="{{ $value }}" @selected(old('type') === $value)>{{ $type['label'] }} — {{ $type['desc'] }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1.5 text-[12px] leading-5 text-dim">{{ __('identity.registration.type_mismatch_warning') }}</p>
                    </div>

                    <div class="py-[9px]">
                        <label for="city_id" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('identity.auth.city_label') }}</label>
                        <x-input2 name="city_id" type="number" min="1" :value="old('city_id')"/>
                    </div>

                    <div class="my-1 h-px bg-line/60"></div>
                    <p class="py-[9px] text-[12.5px] font-medium leading-[18px] text-ink">{{ __('identity.auth.business_fieldset') }}</p>

                    <div class="py-[9px]">
                        <label for="business_name" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('identity.auth.business_name_label') }}</label>
                        <x-input2 name="business_name" :value="old('business_name')"/>
                    </div>
                    <div class="py-[9px]">
                        <label for="address" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('identity.auth.address_label') }}</label>
                        <x-input2 name="address" :value="old('address')"/>
                    </div>

                    @if ($pending->isNotEmpty())
                        <div class="my-1 h-px bg-line/60"></div>
                        <p class="py-[9px] text-[12.5px] font-medium leading-[18px] text-ink">{{ __('identity.auth.terms_list_intro') }}</p>
                        @foreach ($pending as $doc)
                            <p class="py-[6px] text-[13px] leading-6 text-ink">
                                {{ $doc->title }} — {{ __('identity.auth.version_of', ['version' => $doc->version]) }}
                            </p>
                            <input type="hidden" name="terms_doc_ids[]" value="{{ $doc->id }}">
                            <input type="hidden" name="terms_version_ids[]" value="{{ $doc->version }}">
                            <input type="hidden" name="terms_sha256s[]" value="{{ $doc->body_sha256 }}">
                        @endforeach

                        <div class="py-[9px]">
                            <x-check name="accept_terms" :checked="old('accept_terms')">{{ __('identity.auth.accept_terms_label') }}</x-check>
                            <x-check name="accept_privacy" :checked="old('accept_privacy')">{{ __('identity.auth.accept_privacy_label') }}</x-check>
                        </div>
                    @endif

                    <div class="py-[9px]">
                        <x-btn type="submit" size="md" class="w-full">{{ __('identity.auth.register_submit') }}</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
