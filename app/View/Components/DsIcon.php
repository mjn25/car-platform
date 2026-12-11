<?php

namespace App\View\Components;

use Illuminate\View\Component;

/**
 * Class alias for the design-system icon component (§7).
 *
 * The Laravel 13 vendor tree ships blade-ui-kit/blade-icons (a
 * transitive filament dependency) whose own <x-icon> class alias
 * shadows the app's anonymous resources/views/components/icon.blade.php
 * and answers every icon with SvgNotFound. Registering this class under
 * the same alias from the app provider's boot (which runs after every
 * package boot) restores the design-system renderer as the one true
 * <x-icon> implementation; the inline glyph library stays the single
 * icon source and blade-icons' file-based sets stay unused.
 */
class DsIcon extends Component
{
    public function __construct(
        public string $name = '',
        public string $class = 'size-5',
        public ?string $strokeWidth = null,
    ) {}

    public function render()
    {
        return view('components.icon');
    }
}
