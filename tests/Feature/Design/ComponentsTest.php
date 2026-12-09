<?php

namespace Tests\Feature\Design;

use Illuminate\Support\Facades\Blade;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * DS step 2 (base components) — the reference component contract §9/§10/§11
 * rendered through the real Blade pipeline (the conventional components/
 * home of the <x-*> tags). Labels are dummy English; components themselves
 * carry no Persian. DS-T10..DS-T23.
 */
class ComponentsTest extends TestCase
{
    /** DS-T10 — Btn: the 42px md primary, haptic 6, variants, loading, disabled. */
    public function test_btn_variants_sizes_and_states(): void
    {
        $btn = Blade::render('<x-btn>Save</x-btn>');
        $this->assertStringContainsString('rounded-full', $btn);
        $this->assertStringContainsString('h-[42px] px-4 text-[13.5px]', $btn);
        $this->assertStringContainsString('bg-brand text-onbrand active:bg-brand-pressed', $btn);
        $this->assertStringContainsString('data-haptic="6"', $btn);
        $this->assertStringContainsString('Save', $btn);
        $this->assertStringContainsString('type="button"', $btn);

        $danger = Blade::render('<x-btn variant="danger">Delete</x-btn>');
        $this->assertStringContainsString('bg-destructive text-onbrand', $danger);

        $secondary = Blade::render('<x-btn variant="secondary">Cancel</x-btn>');
        $this->assertStringContainsString('border border-line bg-paper text-ink active:bg-field', $secondary);

        $sm = Blade::render('<x-btn size="sm">Go</x-btn>');
        $this->assertStringContainsString('h-9 px-3.5 text-[12.5px]', $sm);

        $loading = Blade::render('<x-btn loading>Save</x-btn>');
        $this->assertStringContainsString('animate-spin', $loading);

        $disabled = Blade::render('<x-btn disabled>Save</x-btn>');
        $this->assertStringContainsString('disabled:opacity-45', $disabled);
        $this->assertStringContainsString(' disabled', $disabled);
    }

    /** DS-T11 — Chip: ink/soft active tones, muted idle, the removable disc. */
    public function test_chip_states_and_removable(): void
    {
        $idle = Blade::render('<x-chip>Pick</x-chip>');
        $this->assertStringContainsString('h-8 shrink-0', $idle);
        $this->assertStringContainsString('rounded-full border px-3 text-[12px]', $idle);
        $this->assertStringContainsString('border-line bg-paper text-sub', $idle);
        $this->assertStringContainsString('aria-pressed="false"', $idle);

        $ink = Blade::render('<x-chip :active="true">Picked</x-chip>');
        $this->assertStringContainsString('border-ink bg-ink text-cream', $ink);
        $this->assertStringContainsString('aria-pressed="true"', $ink);

        $soft = Blade::render('<x-chip :active="true" tone="soft">Picked</x-chip>');
        $this->assertStringContainsString('border-transparent bg-field text-ink', $soft);

        $removable = Blade::render('<x-chip :active="true" :removable="true">Picked</x-chip>');
        $this->assertStringContainsString('bg-cream/25', $removable);
    }

    /** DS-T12 — Bdg: the seven tones map exactly. */
    public function test_bdg_tones(): void
    {
        $this->assertStringContainsString('bg-field text-sub', Blade::render('<x-bdg>P</x-bdg>'));
        $this->assertStringContainsString('bg-brand text-onbrand', Blade::render('<x-bdg tone="new">N</x-bdg>'));
        $this->assertStringContainsString('bg-field text-dim dark:bg-white/[0.15] dark:text-white', Blade::render('<x-bdg tone="off">O</x-bdg>'));
        $this->assertStringContainsString('bg-warn-soft text-warn', Blade::render('<x-bdg tone="warn">W</x-bdg>'));
        $this->assertStringContainsString('bg-teal-soft text-teal', Blade::render('<x-bdg tone="teal">T</x-bdg>'));
        $this->assertStringContainsString('bg-brand-soft text-brand', Blade::render('<x-bdg tone="bad">B</x-bdg>'));
        $this->assertStringContainsString('bg-ink text-cream', Blade::render('<x-bdg tone="solid">S</x-bdg>'));
    }

    /** DS-T13 — Check: the green selected box + the popping tick via group-has. */
    public function test_check_row_markup(): void
    {
        $html = Blade::render('<x-check name="opt" value="3">Choice</x-check>');
        $this->assertStringContainsString('name="opt"', $html);
        $this->assertStringContainsString('value="3"', $html);
        $this->assertStringContainsString('group-has-[:checked]:border-green', $html);
        $this->assertStringContainsString('group-has-[:checked]:bg-green', $html);
        $this->assertStringContainsString('group-has-[:checked]:text-on-green', $html);
        $this->assertStringContainsString('data-haptic="6"', $html);
        $this->assertStringContainsString('Choice', $html);

        $checked = Blade::render('<x-check name="opt" :checked="true">Choice</x-check>');
        $this->assertStringContainsString(' checked', $checked);
    }

    /** DS-T14 — SwitchRow: label/track/handle all keyed on group-has-[:checked]. */
    public function test_switch_row_markup(): void
    {
        $html = Blade::render('<x-switch-row name="flag" sub="hint">Label</x-switch-row>');
        $this->assertStringContainsString('min-h-13', $html);
        $this->assertStringContainsString('has-[:checked]:border-brand/50 has-[:checked]:bg-brand-soft', $html);
        $this->assertStringContainsString('group-has-[:checked]:bg-brand', $html);
        $this->assertStringContainsString('group-has-[:checked]:-translate-x-5', $html);
        $this->assertStringContainsString('group-has-[:checked]:text-brand', $html);
        $this->assertStringContainsString('hint', $html);
        $this->assertStringContainsString('name="flag"', $html);
    }

    /** DS-T15 — PickRow: bold ink when chosen, dim slot placeholder when empty. */
    public function test_pick_row_states(): void
    {
        $chosen = Blade::render('<x-pick-row label="Gear" value="Automatic"></x-pick-row>');
        $this->assertStringContainsString('font-bold text-ink', $chosen);
        $this->assertStringContainsString('w-20', $chosen);

        $empty = Blade::render('<x-pick-row label="Gear">e.g. Automatic</x-pick-row>');
        $this->assertStringContainsString('text-dim', $empty);
        $this->assertStringContainsString('e.g. Automatic', $empty);

        $boxed = Blade::render('<x-pick-row label="Gear" :boxed="true" :active="true" value="CVT"></x-pick-row>');
        $this->assertStringContainsString('bg-paper border-ink/50', $boxed);
    }

    /** DS-T16 — Seg: pill width formula, RTL offset, hidden input, aria-selected. */
    public function test_seg_markup(): void
    {
        $html = Blade::render('<x-seg name="sort" :options="$options" selected="new"> </x-seg>', ['options' => [
            ['value' => 'all', 'label' => 'All'],
            ['value' => 'new', 'label' => 'New'],
            ['value' => 'used', 'label' => 'Used'],
        ]]);
        $this->assertStringContainsString('data-seg', $html);
        $this->assertStringContainsString('width: calc((100% - 8px) / 3)', $html);
        $this->assertStringContainsString('translateX(-100%)', $html); // selected = index 1
        $this->assertStringContainsString('type="hidden" name="sort" value="new"', str_replace('  ', ' ', $html));
        $this->assertStringContainsString('aria-selected="true"', $html);
        $this->assertStringContainsString('transition-transform duration-200 ease-out', $html);
        $this->assertStringContainsString('dark:bg-[#333333]', $html);
    }

    /** DS-T17 — CarImg: aspect ratio, lazy, and the icon fallback when empty. */
    public function test_car_img_fallback(): void
    {
        $empty = Blade::render('<x-car-img/>');
        $this->assertStringContainsString('aspect-ratio: 4/3', $empty);
        $this->assertStringContainsString('bg-field', $empty);
        $this->assertStringContainsString('data-carimg', $empty);
        $this->assertStringContainsString('strokeWidth="1.5"', str_replace('stroke-width', 'strokeWidth', $empty));
        $this->assertStringContainsString('size-10 text-dim', $empty);

        $with = Blade::render('<x-car-img src="/x.jpg" alt="Car"/>');
        $this->assertStringContainsString('src="/x.jpg"', $with);
        $this->assertStringContainsString('loading="lazy"', $with);
        $this->assertStringContainsString('alt="Car"', $with);
    }

    /** DS-T18 — Input2/Textarea2: the 42px field, focus ink, error state. */
    public function test_input_and_textarea_error_states(): void
    {
        $plain = Blade::render('<x-input2 name="phone" value="0912"/>');
        $this->assertStringContainsString('h-[42px]', $plain);
        $this->assertStringContainsString('border-transparent focus:border-ink', $plain);
        $this->assertStringContainsString('name="phone"', $plain);

        $error = Blade::render('<x-input2 name="phone" error="Invalid number"/>');
        $this->assertStringContainsString('border-destructive', $error);
        $this->assertStringContainsString('Invalid number', $error);
        $this->assertStringContainsString('size-3.5', $error);
        $this->assertStringContainsString('text-brand', $error);

        $area = Blade::render('<x-textarea2 name="desc" rows="5"></x-textarea2>');
        $this->assertStringContainsString('leading-7', $area);
        $this->assertStringContainsString('rows="5"', $area);
    }

    /** DS-T19 — Navbar: items, active state, red badge, the elevated admin add. */
    public function test_navbar_items_badges_and_admin_add(): void
    {
        $items = [
            ['icon' => 'XHome', 'label' => 'Home', 'url' => '/', 'active' => true],
            ['icon' => 'XUser', 'label' => 'Account', 'url' => '/account', 'active' => false, 'badge' => 2, 'k' => 1.05],
        ];
        $plain = Blade::render('<x-navbar :items="$items"/>', ['items' => $items]);
        $this->assertStringContainsString('fixed inset-x-0 bottom-0 z-40 border-t border-line bg-paper', $plain);
        $this->assertStringContainsString('size-[23px] text-ink', $plain);
        $this->assertStringContainsString('size-[23px] text-dim', $plain);
        $this->assertStringContainsString('aria-current="page"', $plain);
        $this->assertStringContainsString('rounded-full bg-red', $plain);
        $this->assertStringContainsString('anim-pop', $plain);
        $this->assertStringContainsString('scale(1.05)', $plain);
        $this->assertStringContainsString('text-[10px] leading-[13px] font-bold text-ink', str_replace('  ', ' ', $plain));
        $this->assertStringContainsString('pb-[max(env(safe-area-inset-bottom),2px)]', $plain);

        $admin = Blade::render('<x-navbar :items="$items" addUrl="/ads/new" addLabel="Add"/>', ['items' => $items]);
        $this->assertStringContainsString('href="/ads/new"', $admin);
        $this->assertStringContainsString('size-12 -translate-y-2.5', $admin);
        $this->assertStringContainsString('rounded-full bg-brand text-onbrand shadow-seg', $admin);
        $this->assertStringContainsString('aria-label="Add"', $admin);
    }

    /** DS-T20 — PageHeader: 49px header, back button, compact variant, actions slot. */
    public function test_page_header_markup(): void
    {
        $header = Blade::render('<x-page-header title="My ads" backUrl="/panel" backLabel="Back"><x-bdg tone="new">3</x-bdg></x-page-header>');
        $this->assertStringContainsString('h-[49px]', $header);
        $this->assertStringContainsString('sticky top-0 z-30', $header);
        $this->assertStringContainsString('bg-cream/95', $header);
        $this->assertStringContainsString('backdrop-blur', $header);
        $this->assertStringContainsString('href="/panel"', $header);
        $this->assertStringContainsString('aria-label="Back"', $header);
        $this->assertStringContainsString('text-[17px] font-bold', $header);
        $this->assertStringContainsString('size-5', $header); // the back glyph
        $this->assertStringContainsString('ms-auto', $header);

        $compact = Blade::render('<x-page-header title="Reorder" :compact="true"/>');
        $this->assertStringContainsString('h-12', $compact);
    }

    /** DS-T21 — Icons: every known name renders monochrome currentColor SVG. */
    public function test_icon_set_renders(): void
    {
        foreach ([
            'XHome', 'XSearch', 'XHeart', 'XUser', 'XSettings', 'XPlusCircle',
            'XClose', 'XCheck', 'XChevronDown', 'LoaderCircle', 'AlertTriangle',
            'ArrowRight', 'Plus', 'Phone', 'CarFront',
        ] as $name) {
            $svg = Blade::render('<x-icon name="'.$name.'" class="size-5"/>');
            $this->assertStringContainsString('<svg', $svg);
            $this->assertStringContainsString('currentColor', $svg);
            $this->assertStringContainsString('fill="none"', $svg);
            $this->assertStringContainsString('aria-hidden="true"', $svg);
        }
        $check = Blade::render('<x-icon name="XCheck"/>');
        $this->assertStringContainsString('viewBox="0 0 11 8"', $check);
        $this->assertStringContainsString('stroke-width="2"', $check);
    }

    /** DS-T22 — Icons: an unknown name fails loudly (500), never silently empty. */
    public function test_unknown_icon_fails_loudly(): void
    {
        $this->expectException(HttpException::class);
        Blade::render('<x-icon name="Nope"/>');
    }

    /** DS-T23 — SectionTitle: 15px bold + trailing slot. */
    public function test_section_title(): void
    {
        $html = Blade::render('<x-section-title title="Cars">7</x-section-title>');
        $this->assertStringContainsString('text-[15px] font-bold', $html);
        $this->assertStringContainsString('Cars', $html);
        $this->assertStringContainsString('7', $html);
    }
}
