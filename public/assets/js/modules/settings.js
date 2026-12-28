import { apiRequest } from '../api.js';
import { escapeHtml, formatRupiah } from './format.js';
import { clearFormErrors, showFormErrors } from './modal.js';
import { toggleTheme } from './theme.js';
import { showToast } from './toast.js';

async function loadWallets() {
  const list = document.getElementById('walletSettingsList');
  if (!list) return;

  try {
    const data = await apiRequest('/api/wallets');
    const wallets = Array.isArray(data.wallets) ? data.wallets : [];
    list.innerHTML = '';

    for (const w of wallets) {
      const form = document.createElement('form');
      form.className = 'field';
      form.style.padding = '12px';
      form.style.borderRadius = '12px';
      form.style.backgroundColor = 'var(--color-elevated)';
      form.style.border = '1px solid var(--color-border)';
      form.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
          <label class="field-label" style="color:var(--color-text);font-weight:600;">${escapeHtml(w.name)}</label>
          <span class="section-subtitle tabular" style="margin:0;">Saldo saat ini: <strong style="color:var(--color-primary);">${escapeHtml(formatRupiah(w.current_balance))}</strong></span>
        </div>
        <div style="display:flex;gap:8px;margin-top:6px;">
          <input name="initial_balance" type="number" inputmode="numeric" min="0" step="1" class="input tabular" value="${w.initial_balance}" required aria-label="Saldo awal ${escapeHtml(w.name)}">
          <button type="submit" class="btn btn-primary btn-sm" style="min-height:44px;">Simpan</button>
        </div>
        <p class="field-error" data-error-for="initial_balance"></p>
      `;

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearFormErrors(form);
        const btn = form.querySelector('button');
        const val = Math.floor(Number(form.querySelector('input').value));
        btn.disabled = true;
        try {
          await apiRequest(`/api/wallets/${w.id}`, {
            method: 'PUT',
            body: { initial_balance: val },
          });
          showToast(`Saldo awal ${w.name} diperbarui.`);
          await loadWallets();
        } catch (err) {
          if (err.fields && Object.keys(err.fields).length > 0) {
            showFormErrors(form, err.fields);
          } else {
            showToast(err.message || 'Gagal menyimpan saldo awal.', 'error');
          }
        } finally {
          btn.disabled = false;
        }
      });

      list.appendChild(form);
    }
  } catch (err) {
    list.innerHTML = `<div class="state-box text-danger">${escapeHtml(err.message || 'Gagal memuat dompet.')}</div>`;
  }
}

async function loadCategories() {
  const list = document.getElementById('categorySettingsList');
  if (!list) return;

  try {
    const data = await apiRequest('/api/categories');
    const items = Array.isArray(data.items) ? data.items : [];
    list.innerHTML = '';

    for (const c of items) {
      const div = document.createElement('div');
      div.className = 'category-item';
      div.innerHTML = `
        <span style="font-size:0.8125rem;font-weight:500;" class="truncate">${escapeHtml(c.name)}</span>
        <span class="badge ${c.type === 'income' ? 'badge-primary' : 'badge-muted'}">${c.type === 'income' ? 'Pemasukan' : 'Pengeluaran'}</span>
      `;
      list.appendChild(div);
    }
  } catch (err) {
    list.innerHTML = `<div class="state-box text-danger">${escapeHtml(err.message || 'Gagal memuat kategori.')}</div>`;
  }
}

export function initSettingsPage() {
  if (!document.getElementById('walletSettingsList')) return;

  const themeBtn = document.getElementById('settingsThemeBtn');
  if (themeBtn) themeBtn.addEventListener('click', toggleTheme);

  const pwForm = document.getElementById('passwordForm');
  if (pwForm) {
    pwForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearFormErrors(pwForm);
      const btn = document.getElementById('passwordSubmitBtn');
      btn.disabled = true;
      try {
        await apiRequest('/api/settings/password', {
          method: 'PUT',
          body: {
            current_password: document.getElementById('currentPassword').value,
            new_password: document.getElementById('newPassword').value,
            confirm_password: document.getElementById('confirmPassword').value,
          },
        });
        pwForm.reset();
        showToast('Password berhasil diperbarui.');
      } catch (err) {
        if (err.fields && Object.keys(err.fields).length > 0) {
          showFormErrors(pwForm, err.fields);
        } else {
          showToast(err.message || 'Gagal mengganti password.', 'error');
        }
      } finally {
        btn.disabled = false;
      }
    });
  }

  const catForm = document.getElementById('addCategoryForm');
  if (catForm) {
    catForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearFormErrors(catForm);
      const btn = catForm.querySelector('button[type="submit"]');
      btn.disabled = true;
      try {
        await apiRequest('/api/categories', {
          method: 'POST',
          body: {
            name: document.getElementById('catName').value.trim(),
            type: document.getElementById('catType').value,
            icon: 'tag',
          },
        });
        catForm.reset();
        showToast('Kategori baru ditambahkan.');
        await loadCategories();
      } catch (err) {
        if (err.fields && Object.keys(err.fields).length > 0) {
          showFormErrors(catForm, err.fields);
        } else {
          showToast(err.message || 'Gagal menambah kategori.', 'error');
        }
      } finally {
        btn.disabled = false;
      }
    });
  }

  loadWallets();
  loadCategories();
}
