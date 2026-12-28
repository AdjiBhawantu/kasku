import { apiRequest } from '../api.js';
import { iconSvg } from '../../vendor/icons.js';
import { escapeHtml, formatRupiah } from './format.js';
import { askConfirm } from './modal.js';
import { showToast } from './toast.js';

let currentSearch = '';

export function setDebtSearch(q) {
  currentSearch = q;
  loadDebts();
}

export async function loadDebts() {
  const grid = document.getElementById('debtGrid');
  if (!grid) return;

  grid.innerHTML = '<div class="card"><div class="state-box">Memuat catatan hutang...</div></div>';

  try {
    const q = currentSearch ? `?search=${encodeURIComponent(currentSearch)}` : '';
    const data = await apiRequest(`/api/debts${q}`);
    const items = Array.isArray(data.items) ? data.items : [];

    const totalEl = document.getElementById('debtSummaryTotal');
    const countEl = document.getElementById('debtSummaryCount');
    if (totalEl) totalEl.textContent = formatRupiah(data.total_remaining || 0);
    if (countEl) countEl.textContent = `${data.active_count || 0} hutang`;

    grid.innerHTML = '';
    if (items.length === 0) {
      grid.innerHTML = '<div class="card" style="grid-column:1 / -1;"><div class="state-box">Belum ada catatan hutang. Klik "Catat hutang" bila ada kewajiban yang perlu dipantau.</div></div>';
      return;
    }

    for (const d of items) {
      const isPaid = d.status === 'paid';
      const paidPct = d.total_amount > 0 ? Math.min(100, Math.round((d.paid_amount / d.total_amount) * 100)) : 0;

      const card = document.createElement('article');
      card.className = `card debt-card ${d.due_flag === 'overdue' ? 'card-danger' : ''}`;

      const dueFlagHtml = d.due_flag_label
        ? `<span class="badge ${d.due_flag === 'overdue' ? 'badge-danger' : 'badge-warning'}">${escapeHtml(d.due_flag_label)}</span>`
        : '';

      const historyHtml = Array.isArray(d.payments) && d.payments.length > 0
        ? `
          <div class="payment-history">
            <p class="section-subtitle" style="font-weight:600;margin:0;">Riwayat Cicilan (${d.payments.length})</p>
            ${d.payments.map((p) => {
              const tenorTag = d.tenor_months ? ` · ${p.installments_paid || 1} bln` : '';
              return `
              <div class="payment-item tabular">
                <span>${escapeHtml(p.paid_at)}${tenorTag}${p.wallet_name ? ' · ' + escapeHtml(p.wallet_name) : ' · Tanpa catat pengeluaran'}</span>
                <strong class="text-primary">${escapeHtml(formatRupiah(p.amount))}</strong>
              </div>`;
            }).join('')}
          </div>
        `
        : '';

      const tenorMetaHtml = (d.tenor_months || d.monthly_installment)
        ? `
          <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;padding:10px 12px;border-radius:10px;background:var(--color-elevated);border:1px solid var(--color-border);">
            <div>
              <p class="section-subtitle" style="margin:0;">Sisa tenor</p>
              <p class="tabular" style="font-size:0.875rem;font-weight:600;">${d.tenor_months ? `${Number(d.remaining_tenor ?? 0)} / ${Number(d.tenor_months)} bln` : '—'}</p>
            </div>
            <div>
              <p class="section-subtitle" style="margin:0;">Cicilan / bulan</p>
              <p class="tabular text-debt" style="font-size:0.875rem;font-weight:600;">${d.monthly_installment ? escapeHtml(formatRupiah(d.monthly_installment)) : '—'}</p>
            </div>
          </div>
        `
        : '';

      const typeBadgeClass = d.debt_type === 'paylater' ? 'badge-info' : 'badge-muted';
      const dueDayText = d.due_day_label ? `${escapeHtml(d.due_day_label)} · ` : '';

      card.innerHTML = `
        <div class="card-header">
          <div class="min-w-0">
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:4px;">
              <span class="badge ${typeBadgeClass}">${escapeHtml(d.debt_type_label || 'Pinjaman')}</span>
              ${dueFlagHtml}
            </div>
            <h2 class="section-title truncate" style="font-size:1rem;">${escapeHtml(d.lender_name)}</h2>
            <p class="section-subtitle">${dueDayText}Berikutnya: ${escapeHtml(d.due_label)}</p>
            ${d.note ? `<p class="section-subtitle" style="margin-top:4px;color:var(--color-text-secondary);">${escapeHtml(d.note)}</p>` : ''}
          </div>
          <span class="badge ${isPaid ? 'badge-primary' : 'badge-debt'}" style="flex-shrink:0;">${escapeHtml(d.status_label)}</span>
        </div>

        <div style="display:flex;flex-direction:column;gap:8px;">
          <div class="progress-row tabular">
            <span class="text-muted">Sisa hutang</span>
            <span class="text-muted">Total ${escapeHtml(formatRupiah(d.total_amount))}</span>
          </div>
          <p class="tabular" style="font-size:1.35rem;font-weight:700;">${escapeHtml(formatRupiah(d.remaining_amount))}</p>
          <div class="progress-track">
            <div class="progress-fill progress-fill--safe" style="width:${paidPct}%;"></div>
          </div>
          <p class="section-subtitle tabular" style="margin:0;">Terbayar ${paidPct}% (${escapeHtml(formatRupiah(d.paid_amount))})</p>
        </div>

        ${tenorMetaHtml}

        <div class="debt-actions">
          ${isPaid ? '' : `
            <button type="button" class="btn btn-primary btn-sm" data-pay-partial>Bayar Cicilan</button>
            <button type="button" class="btn btn-secondary btn-sm" data-pay-full>Tandai Lunas</button>
          `}
          <button type="button" class="btn btn-secondary btn-sm" data-edit-debt aria-label="Ubah hutang">${iconSvg('pencil', 14)} <span>Ubah</span></button>
          <button type="button" class="btn btn-danger btn-sm" data-delete-debt aria-label="Hapus hutang">${iconSvg('trash-2', 14)}</button>
        </div>

        ${historyHtml}
      `;

      const payPartialBtn = card.querySelector('[data-pay-partial]');
      if (payPartialBtn) {
        payPartialBtn.addEventListener('click', () => {
          window.dispatchEvent(new CustomEvent('kasku:pay-debt', { detail: { debt: d, full: false } }));
        });
      }

      const payFullBtn = card.querySelector('[data-pay-full]');
      if (payFullBtn) {
        payFullBtn.addEventListener('click', () => {
          window.dispatchEvent(new CustomEvent('kasku:pay-debt', { detail: { debt: d, full: true } }));
        });
      }

      card.querySelector('[data-edit-debt]').addEventListener('click', () => {
        window.dispatchEvent(new CustomEvent('kasku:edit-debt', { detail: d }));
      });

      card.querySelector('[data-delete-debt]').addEventListener('click', async () => {
        const ok = await askConfirm({
          title: 'Hapus Catatan Hutang',
          message: `Hapus hutang "${d.lender_name}"? Riwayat cicilan akan dihapus, sedangkan transaksi pengeluaran yang sudah tercatat tetap disimpan.`,
          confirmLabel: 'Hapus',
          danger: true,
        });
        if (!ok) return;

        try {
          await apiRequest(`/api/debts/${d.id}`, { method: 'DELETE' });
          showToast('Catatan hutang dihapus.');
          await loadDebts();
        } catch (err) {
          showToast(err.message || 'Gagal menghapus hutang.', 'error');
        }
      });

      grid.appendChild(card);
    }
  } catch (err) {
    grid.innerHTML = `<div class="card"><div class="state-box text-danger">${escapeHtml(err.message || 'Gagal memuat hutang.')}</div></div>`;
  }
}

export function initDebtsPage() {
  if (!document.getElementById('debtGrid')) return;
  loadDebts();
}
