{{-- §11 App bar (home): sticky, paper, h-12 — the neutral brand mark on
    one side and the inline navigation on desktop (US-ADM-03 responsive
    header) plus the theme toggle (Sun/Moon, class-strategy) on the other.
    On phones the inline links hide and the bottom navbar takes over.
    Under an admin/preview bar the caller shifts it with top-11. --}}
<header {{ $attributes->merge(['class' => 'sticky top-0 z-30 border-b border-line bg-paper']) }}>
    <div class="mx-auto flex h-12 max-w-5xl items-center justify-between px-4">
        <a href="/" data-haptic="6" class="flex items-center">
            @if (trim((string) $slot) !== '')
                {{ $slot }}
            @else
                <x-brand-mark/>
            @endif
        </a>
        <div class="flex items-center gap-1.5">
            {{-- the desktop inline nav: hidden on phones, the bottom navbar covers them --}}
            <nav class="hidden items-center gap-1 md:flex">
                <a href="/" data-haptic="6"
                   class="grid h-9 place-items-center rounded-full px-3.5 text-[13px] font-medium text-ink active:bg-field">
                    {{ __('public.home_nav') }}
                </a>
                <a href="{{ route('ads.index') }}" data-haptic="6"
                   class="grid h-9 place-items-center rounded-full px-3.5 text-[13px] font-medium text-ink active:bg-field">
                    {{ __('public.ads_title') }}
                </a>
                <a href="{{ route('blog.index') }}" data-haptic="6"
                   class="grid h-9 place-items-center rounded-full px-3.5 text-[13px] font-medium text-ink active:bg-field">
                    {{ __('blog.public.nav') }}
                </a>
                <a href="{{ auth()->check() ? route('panel.home') : route('login') }}" data-haptic="6"
                   class="grid h-9 place-items-center rounded-full bg-ink/5 px-3.5 text-[13px] font-bold text-ink active:bg-field">
                    {{ __('public.account') }}
                </a>
            </nav>
            <button type="button" data-theme-toggle data-haptic="6"
                    class="grid size-9 place-items-center rounded-full bg-ink/5 text-ink active:scale-95"
                    aria-label="theme">
                <x-icon name="Sun" class="size-[18px] block dark:hidden"/>
                <x-icon name="Moon" class="size-[18px] hidden dark:block"/>
            </button>
        </div>
    </div>
</header>
