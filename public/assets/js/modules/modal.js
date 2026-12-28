let lastFocused = null;
const openStack = [];

export function openModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;
  if (openStack.length === 0) {
    lastFocused = document.activeElement;
  }
  modal.classList.remove('hidden');
  openStack.push(id);

  const focusable = modal.querySelector('input:not([type="hidden"]), select, button, [tabindex="0"]');
  if (focusable) {
    window.setTimeout(() => focusable.focus(), 20);
  }
}

export function closeModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;
  modal.classList.add('hidden');
  const idx = openStack.indexOf(id);
  if (idx !== -1) openStack.splice(idx, 1);

  if (openStack.length === 0 && lastFocused && typeof lastFocused.focus === 'function') {
    lastFocused.focus();
    lastFocused = null;
  }
}

export function closeTopModal() {
  if (openStack.length === 0) return;
  closeModal(openStack[openStack.length - 1]);
}

export function clearFormErrors(form) {
  form.querySelectorAll('.field-error').forEach((el) => {
    el.textContent = '';
  });
  form.querySelectorAll('.is-invalid').forEach((el) => {
    el.classList.remove('is-invalid');
  });
}

export function showFormErrors(form, fields = {}) {
  clearFormErrors(form);
  let firstInvalid = null;
  for (const [name, msg] of Object.entries(fields)) {
    const errEl = form.querySelector(`[data-error-for="${name}"]`);
    if (errEl) errEl.textContent = String(msg);
    const inputEl = form.querySelector(`[name="${name}"]`);
    if (inputEl) {
      inputEl.classList.add('is-invalid');
      if (!firstInvalid) firstInvalid = inputEl;
    }
  }
  if (firstInvalid) firstInvalid.focus();
}

export function askConfirm({ title = 'Konfirmasi', message, confirmLabel = 'Ya, lanjutkan', danger = true }) {
  return new Promise((resolve) => {
    const modal = document.getElementById('confirmModal');
    const titleEl = document.getElementById('confirmModalTitle');
    const msgEl = document.getElementById('confirmModalMessage');
    const okBtn = document.getElementById('confirmModalOkBtn');

    if (!modal || !okBtn) {
      resolve(window.confirm(message));
      return;
    }

    titleEl.textContent = title;
    msgEl.textContent = message;
    okBtn.textContent = confirmLabel;
    okBtn.className = danger ? 'btn btn-danger' : 'btn btn-primary';

    const cleanup = () => {
      okBtn.removeEventListener('click', onOk);
      modal.removeEventListener('click', onBackdrop);
      modal.querySelectorAll('[data-close-modal="confirmModal"]').forEach((b) => {
        b.removeEventListener('click', onCancel);
      });
    };

    const onOk = () => {
      cleanup();
      closeModal('confirmModal');
      resolve(true);
    };

    const onCancel = () => {
      cleanup();
      resolve(false);
    };

    const onBackdrop = (e) => {
      if (e.target === modal) {
        cleanup();
        closeModal('confirmModal');
        resolve(false);
      }
    };

    okBtn.addEventListener('click', onOk);
    modal.addEventListener('click', onBackdrop);
    modal.querySelectorAll('[data-close-modal="confirmModal"]').forEach((b) => {
      b.addEventListener('click', onCancel);
    });

    openModal('confirmModal');
  });
}

export function initModalBindings() {
  document.addEventListener('click', (e) => {
    const closeBtn = e.target.closest('[data-close-modal]');
    if (closeBtn) {
      closeModal(closeBtn.getAttribute('data-close-modal'));
      return;
    }
    if (e.target.classList && e.target.classList.contains('modal-backdrop')) {
      closeModal(e.target.id);
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeTopModal();
    }
  });
}
