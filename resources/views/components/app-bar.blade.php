{{-- §11 App bar (home): sticky, paper, h-12 — the neutral brand mark on
    one side and the theme toggle (Sun/Moon, class-strategy) on the other.
    Under an admin/preview bar the caller shifts it with top-11. --}}
<header {{ $attributes->merge(['class' => 'sticky top-0 z-30 border-b border-line bg-paper']) }}>
    <div class="flex h-12 items-center justify-between px-4">
        <a href="/" data-haptic="6" class="flex items-center">
            @isset($slot)
                {{ $slot }}
            @else
                <x-brand-mark/>
            @endisset
        </a>
        <button type="button" data-theme-toggle data-haptic="6"
                class="grid size-9 place-items-center rounded-full bg-ink/5 text-ink active:scale-95"
                aria-label="theme">
            <x-icon name="Sun" class="size-[18px] block dark:hidden"/>
            <x-icon name="Moon" class="size-[18px] hidden dark:block"/>
        </button>
    </div>
</header>
