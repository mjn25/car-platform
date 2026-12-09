/**
 * DS §25 — the toast queue: a single DOM printer fed by toast(msg, opts)
 * and the server flash (session('toast') arrives via data-toast-payload).
 * Max three simultaneous toasts, auto-dismiss per variant.
 */
const LIMIT = 3;
const DURATIONS = { default: 2200, error: 2600, green: 2600 };

export function toast(message, opts = {}) {
  const container = document.getElementById('toasts');
  if (! container) {
    return;
  }
  while (container.children.length >= LIMIT) {
    container.firstElementChild.remove();
  }

  const el = document.createElement('div');
  el.setAttribute('data-toast', '');
  if (opts.variant && opts.variant !== 'default') {
    el.classList.add(`toast-${opts.variant}`);
  }
  el.textContent = message;
  container.appendChild(el);
  if (opts.variant === 'green') {
    window.haptic?.(10);
  }

  setTimeout(() => el.remove(), DURATIONS[opts.variant] ?? DURATIONS.default);
}

export function bootToasts() {
  const container = document.getElementById('toasts');
  if (! container) {
    return;
  }
  const payload = container.dataset.toastPayload; // session('toast') flash
  if (payload) {
    const { message, variant } = JSON.parse(payload);
    toast(message, { variant });
  }
  document.querySelectorAll('[data-toast-on-click]').forEach((el) => {
    el.addEventListener('click', () => toast(el.dataset.toastOnClick, { variant: el.dataset.toastVariant || 'default' }));
  });
}
