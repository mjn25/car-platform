/**
 * shrink.js (design-system §12): the home identity logo shrinks from 84
 * to 56 once the page scrolls past 24px — a pure class swap, no JS
 * animation loop. Elements opt in with data-shrink="84|56".
 */
export function initShrink() {
    const targets = [...document.querySelectorAll('[data-shrink]')];
    if (targets.length === 0) {
        return;
    }
    const apply = () => {
        const shrunk = window.scrollY > 24;
        targets.forEach((element) => {
            const [big, small] = (element.dataset.shrink ?? '84|56').split('|');
            element.classList.toggle(big, !shrunk);
            element.classList.toggle(small, shrunk);
        });
    };
    apply();
    window.addEventListener('scroll', apply, { passive: true });
}
