/**
 * The haptic map of the reference (design-system §۸): one tiny vibration
 * per interaction class. Blades opt in with data-haptic="<ms>"; the
 * delegate below fires it once per click so no view needs its own JS.
 */
export function haptic(ms = 6) {
    if (typeof navigator !== 'undefined' && typeof navigator.vibrate === 'function') {
        navigator.vibrate(ms);
    }
}

export function initHaptics() {
    document.addEventListener(
        'click',
        (event) => {
            const control = event.target.closest('[data-haptic]');
            if (control) {
                haptic(Number.parseInt(control.dataset.haptic, 10) || 6);
            }
        },
        { passive: true },
    );
}
