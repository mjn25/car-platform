@props(['name', 'options', 'selected' => null])

{{-- §9 Seg — the segmented toggle: a white pill gliding with
    translateX(-idx*100%) (RTL — the reference formula), pure CSS motion
    (seg.js only flips styles/state), a hidden input carries the value.
    Option entries may carry a 'url' — those render as GET links (the
    home chips pattern) and the hidden input is omitted.
    Options: [['value' => ..., 'label' => ...], ...] --}}
@php
    $index = collect($options)->search(fn ($o) => $o['value'] === $selected);
    $index = $index === false ? 0 : $index;
    $asLinks = isset($options[0]['url']);
@endphp
<div {{ $attributes->merge(['class' => 'relative flex h-[38px] items-center rounded-full bg-soft p-1', 'data-seg' => true, 'role' => 'tablist']) }}>
    <span data-seg-pill
          class="absolute bottom-1 top-1 start-1 rounded-full bg-paper transition-transform duration-200 ease-out dark:bg-[#333333]"
          style="width: calc((100% - 8px) / {{ max(count($options), 1) }}); transform: translateX({{- $index * 100 }}%)"></span>
    @foreach ($options as $option)
        @if ($asLinks)
            <a href="{{ $option['url'] }}" data-seg-option data-value="{{ $option['value'] }}" data-haptic="5"
               aria-selected="{{ $option['value'] === $selected ? 'true' : 'false' }}"
               class="relative z-10 flex-1 truncate px-3 py-1.5 text-center text-[12.5px] font-medium transition-colors
                      {{ $option['value'] === $selected ? 'text-ink' : 'text-sub' }}">{{ $option['label'] }}</a>
        @else
            <button type="button" data-seg-option data-value="{{ $option['value'] }}" data-haptic="5"
                    aria-selected="{{ $option['value'] === $selected ? 'true' : 'false' }}"
                    class="relative z-10 flex-1 truncate px-3 py-1.5 text-[12.5px] font-medium transition-colors
                           {{ $option['value'] === $selected ? 'text-ink' : 'text-sub' }}">{{ $option['label'] }}</button>
        @endif
    @endforeach
    @unless ($asLinks)
        <input type="hidden" name="{{ $name }}" value="{{ $selected }}">
    @endunless
</div>
