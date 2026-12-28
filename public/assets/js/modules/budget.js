import { apiRequest } from '../api.js';
import { escapeHtml, formatRupiah, updateOverbudgetBadges } from './format.js';
import { showToast } from './toast.js';

let currentMonth = '';

export async function loadBudgets() {
  const grid = document.getElementById('budgetGrid');
  const notice = document.getElementById('budgetNotice');
  if (!grid) return;

  grid.innerHTML = '<div class="card"><div class="state-box">Memuat anggaran...</div></div>';
  if (notice) notice.classList.add('hidden');

  try {
    const data = await apiRequest(`/api/budgets?month=${encodeURIComponent(currentMonth)}`);
    const items = Array.isArray(data.items) ? data.items : [];

    updateOverbudgetBadges(data.overbudget_count);

    if (notice && data.copied_from_previous) {
      notice.textContent = `Batas anggaran ${data.month_label} disalin otomatis dari bulan sebelumnya.`;
      notice.classList.remove('hidden');
    }

    grid.innerHTML = '';
    if (items.length === 0) {
      grid.innerHTML = '<div class="card"><div class="state-box">Belum ada kategori pengeluaran.</div></div>';
      return;
    }

    for (const item of items) {
      const card = document.createElement('article');
      card.className = `card budget-card ${item.is_overbudget ? 'card-danger' : ''}`;

      const badgeClass = item.status === 'overbudget'
        ? 'badge-danger'
        : item.status === 'warning'
          ? 'badge-warning'
          : item.status === 'safe'
            ? 'badge-primary'
            : 'badge-muted';

      const fillClass = item.status === 'overbudget'
        ? 'progress-fill--overbudget'
        : item.status === 'warning'
          ? 'progress-fill--warning'
          : 'progress-fill--safe';

      const pct = Math.min(100, Number(item.percentage || 0));
      const detailRight = item.limit_amount <= 0
        ? 'Belum diatur'
        : item.is_overbudget
          ? `+${formatRupiah(item.over_amount)} melebihi batas`
          : `Sisa ${formatRupiah(item.remaining_amount)}`;

      card.innerHTML = `
        <div class="card-header">
          <div class="min-w-0">
            <h2 class="section-title truncate" style="font-size:0.9375rem;">${escapeHtml(item.category_name)}</h2>
            <p class="section-subtitle tabular">${item.limit_amount > 0 ? 'Batas ' + escapeHtml(formatRupiah(item.limit_amount)) : 'Belum ada batas bulanan'}</p>
          </div>
          <span class="badge ${badgeClass} tabular">${escapeHtml(item.status_label)}${item.limit_amount > 0 ? ' · ' + item.percentage + '%' : ''}</span>
        </div>

        <div class="progress-track progress-track--lg" role="progressbar" aria-valuenow="${item.percentage}" aria-valuemin="0" aria-valuemax="100" aria-label="Pemakaian anggaran ${escapeHtml(item.category_name)}">
          <div class="progress-fill ${fillClass}" style="width:${item.limit_amount > 0 ? pct : 0}%;"></div>
        </div>

        <div class="progress-row tabular" style="font-size:0.75rem;">
          <span class="text-secondary">Terpakai: <strong style="color:var(--color-text);">${escapeHtml(formatRupiah(item.spent_amount))}</strong></span>
          <span class="${item.is_overbudget ? 'text-danger' : 'text-muted'}" style="${item.is_overbudget ? 'font-weight:600;' : ''}">${escapeHtml(detailRight)}</span>
        </div>

        <form class="budget-edit-row" data-budget-form>
          <input type="number" inputmode="numeric" min="0" step="1000" class="input tabular" style="min-height:40px;" value="${item.limit_amount > 0 ? item.limit_amount : ''}" placeholder="Batas (Rp), 0 untuk hapus" aria-label="Batas anggaran ${escapeHtml(item.category_name)}">
          <button type="submit" class="btn btn-secondary btn-sm" style="min-height:40px;">Simpan</button>
        </form>
      `;

      const form = card.querySelector('[data-budget-form]');
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = form.querySelector('input');
        const btn = form.querySelector('button');
        const val = input.value.trim() === '' ? 0 : Math.floor(Number(input.value));
        if (Number.isNaN(val) || val < 0) {
          showToast('Batas anggaran harus angka >= 0.', 'error');
          return;
        }
        btn.disabled = true;
        try {
          await apiRequest(`/api/budgets/${item.category_id}`, {
            method: 'PUT',
            body: { month: currentMonth, limit_amount: val },
          });
          showToast(`Batas ${item.category_name} disimpan.`);
          await loadBudgets();
        } catch (err) {
          showToast(err.message || 'Gagal menyimpan batas anggaran.', 'error');
        } finally {
          btn.disabled = false;
        }
      });

      grid.appendChild(card);
    }
  } catch (err) {
    grid.innerHTML = `<div class="card"><div class="state-box text-danger">${escapeHtml(err.message || 'Gagal memuat anggaran.')}</div></div>`;
  }
}

export function initBudgetsPage() {
  const monthInput = document.getElementById('budgetMonthInput');
  if (!document.getElementById('budgetGrid') || !monthInput) return;

  currentMonth = monthInput.value;
  monthInput.addEventListener('change', () => {
    if (monthInput.value) {
      currentMonth = monthInput.value;
      loadBudgets();
    }
  });

  loadBudgets();
}
