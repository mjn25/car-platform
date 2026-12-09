/**
 * The next-themes equivalent (design-system §۰): attribute="class",
 * defaultTheme="light", enableSystem=false. The pre-paint part of this
 * lives inline in the layouts (anti-FOUC); this module handles toggling
 * and keeps the theme-color meta in sync (light #f4f4f6 / dark #0b0b10).
 */
const KEY = 'theme';
const THEME_COLOR = { light: '#f4f4f6', dark: '#0b0b10' };

export function isDark() {
    return document.documentElement.classList.contains('dark');
}

export function applyTheme(dark) {
    document.documentElement.classList.toggle('dark', dark);
    try {
        localStorage.setItem(KEY, dark ? 'dark' : 'light');
    } catch {
        /* private mode: the theme just does not persist */
    }
    document
        .querySelectorAll('meta[name="theme-color"]')
        .forEach((meta) => meta.setAttribute('content', dark ? THEME_COLOR.dark : THEME_COLOR.light));
}

export function toggleTheme() {
    applyTheme(!isDark());
}

export function initTheme() {
    document.addEventListener(
        'click',
        (event) => {
            const toggle = event.target.closest('[data-theme-toggle]');
            if (toggle) {
                toggleTheme();
            }
        },
        { passive: true },
    );
}
