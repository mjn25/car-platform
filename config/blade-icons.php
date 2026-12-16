<?php

/*
 * DS §7 — the icon layer. blade-ui-kit/blade-icons (a filament dependency)
 * registers the default "icon" component that shadows the app's anonymous
 * x-icon, so the design system ships its glyphs as real SVG files in
 * resources/svg (set "default", no prefix) instead of relying on the
 * inline-path component. The names are the same (CarFront, XHome, …) and
 * callers keep passing class/strokeWidth as attributes.
 */

return [

    'sets' => [
        'default' => [
            'path' => 'resources/svg',
            'prefix' => '',
        ],
    ],

    'class' => 'size-5',

    'attributes' => [
        // the design system draws everything: outline, currentColor, no fill
        'fill' => 'none',
        'stroke' => 'currentColor',
        'stroke-linecap' => 'round',
        'stroke-linejoin' => 'round',
    ],

    'components' => [
        // the anonymous x-icon component (resources/views/components/icon.blade.php)
        // is the design-system contract (aria-hidden, fail-loud HttpException) —
        // the blade-icons default alias must NOT shadow it
        'disabled' => true,
        'default' => null,
    ],

];
