/**
 * DS §21/§24 — the raw drag-and-drop (no library): the wizard image grid
 * and the admin ordering grid share this module. Dragging lifts the card
 * (z-50 scale shadow) with haptics, the drop reorders the DOM, and the
 * form input named by data-dnd-input receives the final id sequence.
 */
export function bootDnd() {
  // the order form: the carrier input (ids_order) expands into the
  // ids[] array the PATCH route expects, in the final drag order
  document.querySelectorAll('form[data-dnd-form]').forEach((form) => {
    form.addEventListener('submit', () => {
      const carrier = form.querySelector('input[name="ids_order"]');
      if (! carrier || carrier.value === '') {
        return;
      }
      carrier.remove();
      carrier.value.split(',').forEach((id) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'ids[]';
        input.value = id;
        form.appendChild(input);
      });
    });
  });

  document.querySelectorAll('[data-dnd]').forEach((zone) => {
    const input = zone.dataset.dndInput
      ? document.querySelector(`input[name="${zone.dataset.dndInput}"]`)
      : null;
    let dragged = null;

    zone.querySelectorAll('[data-dnd-item]').forEach((item) => {
      item.setAttribute('draggable', 'true');
      item.addEventListener('dragstart', (event) => {
        dragged = item;
        item.classList.add('opacity-40');
        window.haptic?.(10);
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', item.dataset.dndItem);
      });
      item.addEventListener('dragend', () => {
        item.classList.remove('opacity-40');
        dragged = null;
        window.haptic?.(8);
        if (input) {
          input.value = [...zone.querySelectorAll('[data-dnd-item]')]
            .map((el) => el.dataset.dndItem)
            .join(',');
        }
      });
    });

    zone.addEventListener('dragover', (event) => {
      event.preventDefault();
      if (! dragged || event.target === dragged) {
        return;
      }
      const target = event.target.closest('[data-dnd-item]');
      if (! target || target === dragged) {
        return;
      }
      const rect = target.getBoundingClientRect();
      const after = (event.clientY - rect.top) / rect.height > 0.5;
      target.before(after ? target.nextElementSibling : dragged ?? target);
      if (after && target.nextElementSibling) {
        target.parentElement.insertBefore(dragged, target.nextElementSibling);
      } else {
        target.parentElement.insertBefore(dragged, target);
      }
    });
  });
}
