/**
 * The Bottom Sheet pattern (design-system §18) — one implementation for
 * every sheet in the app: open/close, the 220ms cubic-bezier(.32,.72,0,1)
 * entrance (CSS), drag-to-dismiss (>110px or velocity >550, elastic 0.6),
 * Esc, and a global scroll-lock counter. Blades mark up with
 * <x-sheet id="..."> and open with data-sheet-open="<id>".
 */
let openCount = 0;
let savedY = 0;

function lockScroll() {
    if (openCount === 0) {
        savedY = window.scrollY;
        document.body.style.overflow = 'hidden';
        document.body.style.touchAction = 'none';
    }
    openCount++;
}

function unlockScroll() {
    openCount = Math.max(0, openCount - 1);
    if (openCount === 0) {
        document.body.style.overflow = '';
        document.body.style.touchAction = '';
        window.scrollTo(0, savedY);
    }
}

export function openSheet(id) {
    const sheet = document.getElementById(id);
    if (!sheet || !sheet.hidden) {
        return;
    }
    sheet.hidden = false;
    lockScroll();
    sheet.querySelector('[data-sheet-panel]')?.focus({ preventScroll: true });
}

export function closeSheet(sheet) {
    if (!sheet || sheet.hidden) {
        return;
    }
    sheet.hidden = true;
    unlockScroll();
}

function initDrag(sheet) {
    const panel = sheet.querySelector('[data-sheet-panel]');
    if (!panel || panel.dataset.dragBound === '1') {
        return;
    }
    panel.dataset.dragBound = '1';
    let startY = 0;
    let currentY = 0;
    let dragging = false;
    let lastY = 0;
    let lastT = 0;
    let velocity = 0;

    panel.addEventListener('pointerdown', (event) => {
        if (event.target.closest('[data-sheet-close], button, a, input, select, textarea')) {
            return;
        }
        dragging = true;
        startY = event.clientY;
        currentY = 0;
        lastY = event.clientY;
        lastT = performance.now();
        velocity = 0;
        panel.style.transition = 'none';
    });
    window.addEventListener('pointermove', (event) => {
        if (!dragging) {
            return;
        }
        currentY = Math.max(0, event.clientY - startY); // elastic 0.6 downward
        const now = performance.now();
        velocity = (event.clientY - lastY) / Math.max(now - lastT, 1) * 1000;
        lastY = event.clientY;
        lastT = now;
        panel.style.transform = `translateY(${currentY * 0.6}px)`;
    });
    window.addEventListener('pointerup', () => {
        if (!dragging) {
            return;
        }
        dragging = false;
        panel.style.transition = '';
        panel.style.transform = '';
        if (currentY > 110 || velocity > 550) {
            closeSheet(sheet);
        }
    });
}

export function initBsheet() {
    document.addEventListener(
        'click',
        (event) => {
            const opener = event.target.closest('[data-sheet-open]');
            if (opener) {
                openSheet(opener.dataset.sheetOpen);
                return;
            }
            const closer = event.target.closest('[data-sheet-close]');
            if (closer) {
                closeSheet(closer.closest('[data-sheet]'));
            }
        },
        { passive: true },
    );
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('[data-sheet]:not([hidden])').forEach(closeSheet);
        }
    });
    // bind drag lazily for the sheets currently in the DOM
    document.querySelectorAll('[data-sheet]').forEach(initDrag);
}
