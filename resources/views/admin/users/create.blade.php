@extends('layouts.admin')

@section('title', __('admin.users.create.title'))

@section('adminbar')
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.users') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.users.column_name') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.users.create.title') }}</h1>
    </header>
@endsection

@section('content')
    <div class="page-enter px-4 pt-4 pb-10 lg:mx-auto lg:max-w-3xl">
        @if (session('status'))
            <p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">
                <ul>
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
            @csrf
            <p class="text-[11px] leading-5 text-dim">{{ __('admin.users.create.intro') }}</p>

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.users.create.phone_label') }}</p>
                    <x-input2 name="phone" type="tel" inputmode="tel" :value="old('phone')" required maxlength="20"/>
                    @if ($errors->has('phone'))<p class="mt-1.5 text-[11px] text-destructive">{{ $errors->first('phone') }}</p>@endif
                </div>
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.users.create.type_label') }}</p>
                    <select name="type" required
                            class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                        @foreach ($types as $typeKey => $typeRow)
                            <option value="{{ $typeKey }}" @if ((string) old('type') === $typeKey) selected @endif>{{ $typeRow['label'] }} — {{ $typeRow['desc'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('identity.registration.name_label') }}</p>
                    <x-input2 name="name" type="text" :value="old('name')" maxlength="80"/>
                </div>
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.users.create.city_label') }}</p>
                    <select name="city_id"
                            class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                        <option value="">—</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @if ((string) old('city_id') === (string) $city->id) selected @endif>{{ $city->name_fa }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <p class="pt-[9px] text-[13.5px] font-bold text-ink">{{ __('identity.registration.business_fieldset') }}</p>
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.users.create.business_name_label') }}</p>
                    <x-input2 name="business_name" type="text" :value="old('business_name')" maxlength="120"/>
                    @if ($errors->has('business_name'))<p class="mt-1.5 text-[11px] text-destructive">{{ $errors->first('business_name') }}</p>@endif
                </div>
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.users.create.address_label') }}</p>
                    <textarea name="address" rows="3" maxlength="300"
                              class="w-full rounded-md2 border-2 border-transparent bg-field p-3 text-[13px] leading-6 text-ink outline-none focus:border-ink">{{ old('address') }}</textarea>
                </div>
            </div>

            <x-btn type="submit" size="md" class="w-full">{{ __('admin.users.create.submit') }}</x-btn>
        </form>
    </div>
@endsection
