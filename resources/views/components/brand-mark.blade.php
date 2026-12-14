{{-- The neutral brand mark: the site name in
    text plus the car glyph — everything comes from lang, no wordmark asset. --}}
<span class="flex items-center gap-1.5 bdi">
    <span class="grid size-6 place-items-center rounded-full bg-brand text-onbrand">
        <x-icon name="CarFront" class="size-3.5" strokeWidth="2"/>
    </span>
    <span class="text-[14px] leading-none font-black tracking-[0.02em]">{{ __('public.home_title') }}</span>
</span>
