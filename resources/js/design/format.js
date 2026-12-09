/**
 * DS §26 — the live number formatting for the price inputs: digit
 * grouping while typing (sepDigits), a tolerant parser (parseSep) and
 * the Persian words reading (tomanWords). USD_TO_TOMAN is the fixed
 * stack constant (P).
 */
export const USD_TO_TOMAN = 100000;

const faToEn = (value) => String(value)
  .replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
  .replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));

export function sepDigits(value) {
  const digits = faToEn(value).replace(/[^\d]/g, '');
  return digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

export function parseSep(value) {
  const digits = faToEn(value).replace(/[^\d]/g, '');
  return digits === '' ? null : parseInt(digits, 10);
}

const UNITS = [
  [1000000000, ' میلیارد'],
  [1000000, ' میلیون'],
  [1000, ' هزار'],
];

export function tomanWords(value) {
  let rest = value;
  const parts = [];
  for (const [factor, label] of UNITS) {
    const whole = Math.floor(rest / factor);
    if (whole > 0) {
      parts.push(String(whole).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]) + label);
      rest %= factor;
    }
  }
  if (rest > 0) {
    parts.push(String(rest).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]));
  }
  return parts.length === 0 ? 'صفر' : parts.join(' و ') + ' تومان';
}

/** Wires every [data-price-input] to its live equivalent [data-price-echo];
    a data-price-target hidden input receives the converted toman amount. */
export function bootPriceInputs() {
  document.querySelectorAll('[data-price-input]').forEach((input) => {
    const echo = document.querySelector(`[data-price-echo="${input.dataset.priceInput}"]`);
    const target = input.dataset.priceTarget
      ? document.querySelector(`[name="${input.dataset.priceTarget}"]`)
      : null;
    const sync = () => {
      input.value = sepDigits(input.value);
      const amount = parseSep(input.value);
      const usd = parseSep(input.dataset.usdValue ?? '');
      if (input.dataset.currency === 'usd') {
        if (usd !== null) {
          echo.textContent = tomanWords(usd * USD_TO_TOMAN);
          if (target) {
            target.value = String(usd * USD_TO_TOMAN);
          }
        }
        return;
      }
      echo.textContent = amount !== null ? tomanWords(amount) : '';
      if (target) {
        target.value = amount !== null ? String(amount) : '';
      }
    };
    input.addEventListener('input', sync);
    sync();
  });
}

/** §26 normFa — the search normalizer (JS side, sheets' brand search). */
export function normFa(value) {
  return String(value)
    .replace(/[ىيي]/g, 'ی')
    .replace(/[كک]/g, 'ک')
    .replace(/[\u064B-\u0652]/g, '')
    .replace(/\u200c/g, ' ')
    .toLowerCase();
}

/** [data-filter-list] rows filter by the query in [data-filter-input]. */
export function bootSheetFilters() {
  document.querySelectorAll('[data-filter-list]').forEach((list) => {
    const input = list.parentElement.querySelector('[data-filter-input]');
    if (! input) {
      return;
    }
    const rows = [...list.querySelectorAll('[data-filter-row]')];
    input.addEventListener('input', () => {
      const needle = normFa(input.value).trim();
      rows.forEach((row) => {
        row.hidden = needle !== '' && ! normFa(row.dataset.filterRow).includes(needle);
      });
    });
  });
}

/** Radios marked data-autosubmit reload the step (brand → its models). */
export function bootAutoSubmit() {
  document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => el.closest('form')?.requestSubmit());
  });
}

/** [data-counter-for] mirrors the remaining characters of the textarea. */
export function bootCounters() {
  document.querySelectorAll('[data-counter-for]').forEach((counter) => {
    const field = document.querySelector(counter.dataset.counterFor);
    if (! field) {
      return;
    }
    const sync = () => {
      counter.textContent = String(field.maxLength - field.value.length).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
    };
    field.addEventListener('input', sync);
    sync();
  });
}

/** The currency toggle: switching to USD swaps the price input to the
    dollar field (the stored toman value feeds data-usd-value). */
export function bootCurrencySwitch() {
  document.querySelectorAll('[data-currency-switch]').forEach((radio) => {
    radio.addEventListener('change', () => {
      const input = document.querySelector('[data-price-input]');
      if (! input || ! radio.checked) {
        return;
      }
      input.dataset.currency = 'usd';
      input.dataset.usdValue = radio.dataset.usdValue ?? '';
      input.value = '';
      input.dispatchEvent(new Event('input'));
    });
  });
  // back to toman: a page reload (or re-check) resets the plain input
  document.querySelectorAll('input[name="currency"][value="toman"]').forEach((radio) => {
    radio.addEventListener('change', () => {
      const input = document.querySelector('[data-price-input]');
      if (! input || ! radio.checked) {
        return;
      }
      delete input.dataset.currency;
      input.dispatchEvent(new Event('input'));
    });
  });
}

/** [data-show-when="name=value"] — visible only while that radio is checked. */
export function bootShowWhen() {
  const groups = new Map();
  document.querySelectorAll('[data-show-when]').forEach((el) => {
    const [name, value] = el.dataset.showWhen.split('=');
    if (! groups.has(name)) {
      groups.set(name, document.querySelectorAll(`input[name="${name}"]`));
    }
    el.hidden = true;
    const update = () => {
      const checked = document.querySelector(`input[name="${name}"]:checked`);
      el.hidden = !(checked && checked.value === value);
    };
    groups.get(name).forEach((radio) => radio.addEventListener('change', update));
    update();
  });
}
