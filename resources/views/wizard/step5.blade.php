@extends('layouts.immersive')

@section('title', __('ads.wizard.step5').' — '.__('ads.wizard.counter', ['name' => __('ads.wizard.step5'), 'n' => $step, 'total' => 5]))

@section('content')
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-cream/95 backdrop-blur px-2">
        <a href="{{ route('panel.ads.wizard.step', ['ad' => $ad->id, 'step' => $step - 1]) }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" aria-label="{{ __('public.back') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('ads.wizard.step5') }}</h1>
        <span class="text-[12px] text-sub tnum">{{ __('ads.wizard.counter', ['name' => __('ads.wizard.step5'), 'n' => $step, 'total' => 5]) }}</span>
    </header>

    <x-wizard-progress :steps="$steps" :current="$step" :ad-id="$ad->id"/>

    {{-- §21 — the final step: the description form with the two submit
        actions (publish soft-saves first, then runs the pipeline) --}}
    <div class="page-enter px-4 pt-[18px] pb-[96px]">
        @if ($errors->any())
            <div class="mb-3 rounded-2xl bg-warn-soft p-3 text-[12.5px] leading-6 text-ink">
                @foreach ($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('panel.ads.wizard.save', ['ad' => $ad->id, 'step' => $step]) }}">
            @csrf
            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.description') }}</p>
                    <textarea id="desc-counter" name="description" rows="6" maxlength="5000"
                              class="w-full rounded-md2 border border-line bg-transparent px-3.5 py-3 text-[13.5px] leading-6 text-ink outline-none focus:border-ink">{{ $ad->description }}</textarea>
                    <div class="mt-1.5 flex items-center justify-between">
                        <span data-counter-for="#desc-counter" class="text-[11px] text-dim tnum"></span>
                        <span class="text-[11px] leading-6 text-sub">{{ __('ads.wizard.drag_hint') }}</span>
                    </div>
                </div>
            </div>

            <div class="mt-4 space-y-2">
                <x-btn type="submit" size="lg" class="w-full" variant="success"
                       formaction="{{ route('panel.ads.wizard.publish', $ad->id) }}" formmethod="post">
                    {{ __('ads.wizard.publish') }}
                </x-btn>
                <button type="submit" formaction="{{ route('panel.ads.wizard.save', ['ad' => $ad->id, 'step' => $step]) }}?redirect=stay"
                        class="h-[52px] w-full rounded-full border border-line bg-paper text-[14px] font-medium text-ink active:bg-field">
                    {{ __('ads.panel.save_draft') }}
                </button>
            </div>
        </form>

        {{-- E §9 — the pictures of the draft: the upload form and the
            dnd grid (the PATCH order route takes the final ids sequence) --}}
        <section class="mt-5">
            <h2 class="mb-3 text-[15px] font-bold">{{ __('ads.images.title') }}</h2>

            @if (count($images) > 0)
                <div data-dnd data-dnd-input="ids_order" class="grid grid-cols-3 gap-2">
                    @foreach ($images as $index => $image)
                        <div data-dnd-item="{{ $image['id'] }}"
                             class="relative overflow-hidden rounded-xl border border-line bg-paper">
                            <img src="{{ $image['url'] }}" alt="{{ __('ads.images.picture_alt', ['n' => $index + 1]) }}"
                                 loading="lazy" class="aspect-square w-full object-cover">
                            @php($others = collect($images)->pluck('id')->reject(fn ($id) => (int) $id === (int) $image['id'])->values())
                            @if ($index === 0)
                                <span class="absolute start-1 top-1 rounded-md bg-scrim px-1.5 py-0.5 text-[10px] font-bold text-white">{{ __('ads.wizard.primary_badge') }}</span>
                            @else
                                <form method="POST" action="{{ route('panel.ads.images.order', $ad->id) }}" class="absolute start-1 top-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="ids[]" value="{{ $image['id'] }}">
                                    @foreach ($others as $id)
                                        <input type="hidden" name="ids[]" value="{{ $id }}">
                                    @endforeach
                                    <button type="submit" data-haptic="6" title="{{ __('ads.wizard.primary_badge') }}"
                                            class="grid size-7 place-items-center rounded-full bg-scrim/70 text-white">
                                        <x-icon name="Pin" class="size-3.5 fill-current"/>
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('panel.ads.images.destroy', [$ad->id, $image['id']]) }}"
                                  class="absolute end-1 top-1">
                                @csrf
                                @method('DELETE')
                                <button type="submit" data-haptic="6" title="{{ __('ads.images.delete') }}"
                                        class="grid size-7 place-items-center rounded-full bg-scrim/70 text-white">
                                    <x-icon name="Trash2" class="size-3.5"/>
                                </button>
                            </form>
                            <span class="pointer-events-none absolute bottom-1 end-1 text-white/90">
                                <x-icon name="GripVertical" class="size-4"/>
                            </span>
                        </div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('panel.ads.images.order', $ad->id) }}" class="mt-2" data-dnd-form>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="ids_order" value="">
                    <button type="submit" data-haptic="6"
                            class="h-11 w-full rounded-full border border-line bg-paper text-[14px] font-medium text-ink active:bg-field">
                        {{ __('ads.wizard.save_order') }}
                    </button>
                </form>
                <p class="mt-2 text-[11.5px] leading-6 text-sub">{{ __('ads.wizard.drag_hint') }}</p>
            @endif

            <form method="POST" action="{{ route('panel.ads.images.store', $ad->id) }}" enctype="multipart/form-data" class="mt-3">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-line text-sub active:bg-field">
                        <x-icon name="ImagePlus" class="size-6"/>
                        <span class="text-[11px] font-bold">{{ __('ads.wizard.from_gallery') }}</span>
                        <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
                    </label>
                    <label class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-line text-sub active:bg-field">
                        <x-icon name="Camera" class="size-6"/>
                        <span class="text-[11px] font-bold">{{ __('ads.wizard.camera') }}</span>
                        <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" capture="environment" class="sr-only">
                    </label>
                </div>
                <p class="mt-2.5 text-[11.5px] leading-6 text-sub">{{ __('ads.wizard.image_hint', ['max' => 10]) }}</p>
                <x-btn type="submit" size="md" class="mt-3 w-full">{{ __('ads.images.upload') }}</x-btn>
            </form>
        </section>
    </div>
@endsection
