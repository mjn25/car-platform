/**
 * The Segmented toggle (design-system §9/§8): the white pill glides with a
 * pure-CSS transform — no layout measurement, no jump on scroll (R146).
 * RTL motion: option 0 sits at the inline-start, so index n moves the pill
 * by translateX(-n * 100%) — the reference formula.
 */
export function initSeg() {
    document.addEventListener(
        'click',
        (event) => {
            const button = event.target.closest('[data-seg] [data-seg-option]');
            if (!button || button.getAttribute('aria-selected') === 'true') {
                return;
            }
            const seg = button.closest('[data-seg]');
            const pill = seg.querySelector('[data-seg-pill]');
            const options = [...seg.querySelectorAll('[data-seg-option]')];
            const index = options.indexOf(button);
            if (index < 0 || !pill) {
                return;
            }
            pill.style.transform = `translateX(${-index * 100}%)`;
            options.forEach((option, i) => {
                option.setAttribute('aria-selected', String(i === index));
                option.classList.toggle('text-ink', i === index);
                option.classList.toggle('text-sub', i !== index);
            });
            const input = seg.querySelector('input[type="hidden"]');
            if (input) {
                input.value = button.dataset.value ?? '';
            }
        },
        { passive: true },
    );
}
