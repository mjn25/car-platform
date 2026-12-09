@props(['items', 'addUrl' => null, 'addLabel' => null])

{{-- §10 Navbar — fixed, paper, hairline top edge; items = [['icon', 'label',
    'url', 'active', 'badge', 'k'], ...]; addUrl renders the elevated
    admin "add ad" button (shadow-seg, translate -2.5) between the items.
    Labels/aria come from the caller (lang/fa) — this partial stays
    language-free. --}}
<nav {{ $attributes->merge(['class' => 'fixed inset-x-0 bottom-0 z-40 border-t border-line bg-paper']) }}>
    <div class="mx-auto flex max-w-[520px] items-start pb-[max(env(safe-area-inset-bottom),2px)]">
        @foreach ($items as $i => $item)
            @if ($addUrl !== null && $i === (int) ceil(count($items) / 2))
                <a href="{{ $addUrl }}" data-haptic="8" aria-label="{{ $addLabel }}"
                   class="mx-1 grid size-12 -translate-y-2.5 place-items-center self-center rounded-full bg-brand text-onbrand shadow-seg active:scale-95">
                    <x-icon name="Plus" class="size-6" strokeWidth="2.25"/>
                </a>
            @endif
            <a href="{{ $item['url'] }}" @if ($item['active'] ?? false) aria-current="page" @endif
               class="flex min-w-0 flex-1 flex-col items-center py-[3px]">
                <span class="relative grid h-7 w-[52px] place-items-center">
                    <span class="grid place-items-center" style="transform: scale({{ $item['k'] ?? 1 }});">
                        <x-icon :name="$item['icon']" class="size-[23px] {{ ($item['active'] ?? false) ? 'text-ink' : 'text-dim' }}"/>
                    </span>
                    @if (($item['badge'] ?? 0) > 0)
                        <span class="anim-pop absolute -right-0.5 -top-0.5 z-20 min-w-[16px] rounded-full bg-red px-1 text-center text-[10px] font-bold leading-4 text-white tnum">
                            {{ $item['badge'] }}
                        </span>
                    @endif
                </span>
                <span class="mt-0.5 truncate text-[10px] leading-[13px] {{ ($item['active'] ?? false) ? 'font-bold text-ink' : 'text-dim' }}">
                    {{ $item['label'] }}
                </span>
            </a>
        @endforeach
    </div>
</nav>
