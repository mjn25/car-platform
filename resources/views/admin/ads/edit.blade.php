@extends('layouts.admin')

@section('title', __('admin.ads.action_edit').' #'.$ad->id)

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.ads.show', $ad->id) }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.ads.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold tnum">{{ __('admin.ads.action_edit') }} #{{ $ad->id }}</h1>
    </header>
@endsection

@section('content')
    {{-- the admin edit form: locked fields, row_version and the PUT route
        keep their E contracts --}}
    <div class="page-enter px-4 pt-4 pb-10">
        <p class="text-[12.5px] leading-6 text-sub">{{ __('admin.ads.locked_fields_hint') }}</p>

        @if ($errors->any())
            <ul class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('admin.ads.update', $ad->id) }}" class="mt-4 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            @csrf
            @method('PUT')
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.panel.label_price') }}</p>
                <x-input2 name="price" type="number" :value="old('price', $ad->price)"/>
            </div>
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.mileage') }}</p>
                <x-input2 name="mileage" type="number" :value="old('mileage', $ad->mileage)"/>
            </div>
            @if ($canEditLocked)
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.brand') }}</p>
                    <x-input2 name="brand_id" type="number" :value="old('brand_id', $ad->brand_id)"/>
                </div>
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.year') }}</p>
                    <x-input2 name="year" type="number" :value="old('year', $ad->year)"/>
                </div>
            @endif
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.ads.edit_reason_label') }}</p>
                <x-input2 name="reason" type="text" required/>
            </div>
            <input type="hidden" name="row_version" value="{{ $ad->row_version }}">
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('ads.panel.save_changes') }}</x-btn>
            </div>
        </form>
    </div>
@endsection
