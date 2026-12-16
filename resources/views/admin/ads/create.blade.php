@extends('layouts.admin')

@section('title', __('admin.ads.create.title'))

@section('adminbar')
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.ads') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.ads.list_title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.ads.create.title') }}</h1>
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

        {{-- step one: the owner picker --}}
        <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            <p class="pt-[9px] text-[13.5px] font-bold text-ink">{{ __('admin.ads.create.step_phone') }}</p>
            <form method="GET" action="{{ route('admin.ads.create') }}" class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.ads.create.phone_label') }}</p>
                <div class="flex gap-2">
                    <x-input2 name="phone" type="tel" inputmode="tel" :value="old('phone', $searchedPhone)" class="flex-1"/>
                    <x-btn type="submit" size="md">{{ __('admin.ads.create.phone_submit') }}</x-btn>
                </div>
            </form>
        </div>

        @if ($searchedPhone !== '' && $target === null)
            <p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">
                {{ __('admin.ads.create.owner_missing') }}
            </p>
        @endif

        @if ($target !== null)
            {{-- the owner banner --}}
            <div class="mt-4 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <p class="text-[13.5px] font-bold text-ink">{{ __('admin.ads.create.owner_card') }}</p>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2 text-[12.5px] text-sub tnum">
                    <span>{{ __('admin.users.create.phone_label') }}: {{ \App\Modules\Core\Support\Phone::mask($target->phone) }}</span>
                    <span>{{ __('identity.registration.name_label') }}: {{ $target->name ?? '—' }}</span>
                    <x-bdg :tone="$target->status === 'active' ? 'new' : 'off'">{{ __('admin.users.status_'.$target->status) }}</x-bdg>
                </div>
                @if ($target->status !== 'active')
                    <p role="alert" class="rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">
                        {{ __('admin.ads.create.not_active') }}
                    </p>
                @endif
            </div>

            {{-- step two: the §7 fields --}}
            <form method="POST" action="{{ route('admin.ads.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="user_id" value="{{ $target->id }}">
                <p class="text-[13.5px] font-bold text-ink">{{ __('admin.ads.create.step_fields') }}</p>
                <p class="text-[11px] leading-5 text-dim">{{ __('admin.ads.create.owner_note') }}</p>

                <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.brand') }}</p>
                        <select name="brand_id" required
                                class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                            <option value="">—</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->id }}" @if ((string) old('brand_id') === (string) $brand->id) selected @endif>{{ $brand->name_fa }}</option>
                            @endforeach
                        </select>
                        @if ($errors->has('brand_id'))<p class="mt-1.5 text-[11px] text-destructive">{{ $errors->first('brand_id') }}</p>@endif
                    </div>
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.model') }}</p>
                        <select name="model_id" required
                                class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                            <option value="">—</option>
                            @foreach ($brands as $brand)
                                <optgroup label="{{ $brand->name_fa }}">
                                    @foreach ($models->where('brand_id', $brand->id) as $model)
                                        <option value="{{ $model->id }}" @if ((string) old('model_id') === (string) $model->id) selected @endif>{{ $model->name_fa }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @if ($errors->has('model_id'))<p class="mt-1.5 text-[11px] text-destructive">{{ $errors->first('model_id') }}</p>@endif
                    </div>
                    <div class="grid grid-cols-1 gap-x-3 py-[9px] sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.year') }}</span>
                            <x-input2 name="year" type="number" min="1340" max="2100" :value="old('year')" required/>
                        </label>
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.year_calendar') }}</span>
                            <select name="year_calendar"
                                    class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                                @foreach ($enums['calendars'] as $calendar)
                                    <option value="{{ $calendar }}" @if ((string) old('year_calendar') === $calendar) selected @endif>{{ __('ads.enum.'.$calendar) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.condition') }}</span>
                            <select name="condition"
                                    class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                                @foreach ($enums['conditions'] as $condition)
                                    <option value="{{ $condition }}" @if ((string) old('condition') === $condition) selected @endif>{{ __('ads.enum.'.$condition) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.city') }}</span>
                            <select name="city_id" required
                                    class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                                <option value="">—</option>
                                @foreach ($cities as $city)
                                    <option value="{{ $city->id }}" @if ((string) old('city_id') === (string) $city->id) selected @endif>{{ $city->name_fa }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.color') }}</span>
                            <select name="color_id" required
                                    class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                                <option value="">—</option>
                                @foreach ($colors as $color)
                                    <option value="{{ $color->id }}" @if ((string) old('color_id') === (string) $color->id) selected @endif>{{ $color->name_fa }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.mileage') }}</span>
                            <x-input2 name="mileage" type="number" min="0" :value="old('mileage')"/>
                        </label>
                    </div>
                </div>

                <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                    <div class="grid grid-cols-1 gap-x-3 py-[9px] sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.fuel_type') }}</span>
                            <select name="fuel_type"
                                    class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                                @foreach ($enums['fuel_types'] as $fuel)
                                    <option value="{{ $fuel }}" @if ((string) old('fuel_type') === $fuel) selected @endif>{{ __('ads.enum.'.$fuel) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.gearbox') }}</span>
                            <select name="gearbox"
                                    class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                                @foreach ($enums['gearboxes'] as $gearbox)
                                    <option value="{{ $gearbox }}" @if ((string) old('gearbox') === $gearbox) selected @endif>{{ __('ads.enum.'.$gearbox) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.body_condition') }}</span>
                            <select name="body_condition"
                                    class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                                <option value="">—</option>
                                @foreach ($enums['body_conditions'] as $body)
                                    <option value="{{ $body }}" @if ((string) old('body_condition') === $body) selected @endif>{{ __('ads.enum.'.$body) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.sale_type') }}</span>
                            <select name="sale_type"
                                    class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                                @foreach ($enums['sale_types'] as $sale)
                                    <option value="{{ $sale }}" @if ((string) old('sale_type') === $sale) selected @endif>{{ __('ads.enum.'.$sale) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.price_type') }}</span>
                            <select name="price_type"
                                    class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                                @foreach ($enums['price_types'] as $priceType)
                                    <option value="{{ $priceType }}" @if ((string) old('price_type') === $priceType) selected @endif>{{ __('ads.enum.'.$priceType) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.price') }}</span>
                            <x-input2 name="price" type="number" min="0" :value="old('price')" required/>
                        </label>
                    </div>
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.description') }}</p>
                        <textarea name="description" rows="6" maxlength="5000" required
                                  class="w-full rounded-md2 border-2 border-transparent bg-field p-3 text-[13px] leading-7 text-ink outline-none focus:border-ink">{{ old('description') }}</textarea>
                        @if ($errors->has('description'))<p class="mt-1.5 text-[11px] text-destructive">{{ $errors->first('description') }}</p>@endif
                    </div>
                </div>

                <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.ads.create.images_label') }}</p>
                        <p class="mb-2 text-[11px] leading-5 text-dim">{{ __('admin.ads.create.images_hint') }}</p>
                        <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp"
                               class="w-full rounded-md2 border-2 border-dashed border-line bg-field p-2.5 text-[12px] text-ink file:mr-2 file:rounded-full file:border-0 file:bg-ink file:px-3 file:py-1.5 file:text-[12px] file:text-paper">
                    </div>
                    <div class="grid grid-cols-1 gap-2 py-[9px] sm:grid-cols-2">
                        <button type="submit" name="intent" value="draft" data-haptic="6"
                                class="h-[42px] rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                            {{ __('admin.ads.create.intent_draft') }}
                        </button>
                        <button type="submit" name="intent" value="submit" data-haptic="6"
                                class="h-[42px] rounded-full bg-brand text-[13.5px] font-medium text-onbrand active:bg-brand-pressed">
                            {{ __('admin.ads.create.intent_submit') }}
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endsection
