import { apiRequest } from '../api.js';
import { iconSvg } from '../../vendor/icons.js';
import { escapeHtml, formatRupiah } from './format.js';
import { askConfirm } from './modal.js';
import { showToast } from './toast.js';

let currentFilter = 'all';
let currentPage = 1;
let currentSearch = '';
let currentMonth = '';

export function setTransactionSearch(q) {
  currentSearch = q;
  currentPage = 1;
  const input = document.getElementById('txSearchInput');
  if (input && input.value !== q) input.value = q;
  loadTransactions();
}

export async function loadTransactions() {
  const container = document.getElementById('txListContainer');
  const pagination = document.getElementById('txPagination');
  if (!container) return;

  container.innerHTML = '<div class="state-box">Memuat transaksi...</div>';

  const params = new URLSearchParams({
    filter: currentFilter,
    page: String(currentPage),
    per_page: '20',
  });
  if (currentSearch) params.set('search', currentSearch);
  if (currentMonth) params.set('month', currentMonth);

  try {
    const data = await apiRequest(`/api/transactions?${params.toString()}`);
    const items = Array.isArray(data.items) ? data.items : [];
    const pg = data.pagination || { page: 1, total: 0, total_pages: 1 };

    container.innerHTML = '';
    if (items.length === 0) {
      container.innerHTML = '<div class="state-box">Belum ada transaksi yang sesuai dengan filter ini.</div>';
      if (pagination) pagination.classList.add('hidden');
      return;
    }

    for (const tx of items) {
      const isInc = tx.type === 'income';
      const row = document.createElement('div');
      row.className = 'tx-row';
      const debtBadge = tx.linked_debt_id
        ? '<span class="badge badge-debt" style="margin-left:6px;">Cicilan</span>'
        : '';
      row.innerHTML = `
        <div class="tx-main">
          <span class="tx-icon ${isInc ? 'kpi-icon--primary' : 'kpi-icon--danger'}">
            ${iconSvg(isInc ? 'arrow-down-left' : 'arrow-up-right', 18)}
          </span>
          <div class="min-w-0">
            <p class="tx-title truncate">${escapeHtml(tx.note)}${debtBadge}</p>
            <p class="tx-meta truncate">${escapeHtml(tx.category_name)} · ${escapeHtml(tx.wallet_name)} · ${escapeHtml(tx.date_label)}</p>
          </div>
        </div>
        <div class="tx-right">
          <p class="tx-amount tabular ${isInc ? 'text-primary' : ''}">${isInc ? '+' : '-'}${escapeHtml(formatRupiah(tx.amount))}</p>
          <div class="tx-actions">
            <button type="button" class="tx-action-btn" data-edit-tx aria-label="Ubah transaksi">${iconSvg('pencil', 15)}</button>
            <button type="button" class="tx-action-btn tx-action-btn--danger" data-delete-tx aria-label="Hapus transaksi">${iconSvg('trash-2', 15)}</button>
          </div>
        </div>
      `;

      row.querySelector('[data-edit-tx]').addEventListener('click', () => {
        window.dispatchEvent(new CustomEvent('kasku:edit-tx', { detail: tx }));
      });

      row.querySelector('[data-delete-tx]').addEventListener('click', async () => {
        const msg = tx.linked_debt_id
          ? `Hapus transaksi "${tx.note}"? Cicilan hutang terkait juga akan dibatalkan dan sisa hutang dikembalikan.`
          : `Hapus transaksi "${tx.note}" sebesar ${formatRupiah(tx.amount)}? Saldo dompet akan diperbarui otomatis.`;
        const ok = await askConfirm({
          title: 'Hapus Transaksi',
          message: msg,
          confirmLabel: 'Hapus',
          danger: true,
        });
        if (!ok) return;

        try {
          await apiRequest(`/api/transactions/${tx.id}`, { method: 'DELETE' });
          showToast('Transaksi berhasil dihapus.');
          window.dispatchEvent(new CustomEvent('kasku:data-changed'));
        } catch (err) {
          showToast(err.message || 'Gagal menghapus transaksi.', 'error');
        }
      });

      container.appendChild(row);
    }

    if (pagination) {
      pagination.classList.remove('hidden');
      const info = document.getElementById('txPageInfo');
      const prev = document.getElementById('txPrevPage');
      const next = document.getElementById('txNextPage');
      if (info) info.textContent = `Halaman ${pg.page} dari ${pg.total_pages} (${pg.total} data)`;
      if (prev) prev.disabled = pg.page <= 1;
      if (next) next.disabled = pg.page >= pg.total_pages;
    }
  } catch (err) {
    container.innerHTML = `<div class="state-box text-danger">${escapeHtml(err.message || 'Gagal memuat transaksi.')}</div>`;
    if (pagination) pagination.classList.add('hidden');
  }
}

export async function loadTransfers() {
  const container = document.getElementById('transferListContainer');
  if (!container) return;

  try {
    const data = await apiRequest('/api/transfers');
    const items = Array.isArray(data.items) ? data.items : [];
    container.innerHTML = '';

    if (items.length === 0) {
      container.innerHTML = '<div class="state-box">Belum ada riwayat transfer antar dompet.</div>';
      return;
    }

    for (const tr of items) {
      const row = document.createElement('div');
      row.className = 'tx-row';
      row.innerHTML = `
        <div class="tx-main">
          <span class="tx-icon kpi-icon--info">${iconSvg('repeat', 18)}</span>
          <div class="min-w-0">
            <p class="tx-title truncate">${escapeHtml(tr.from_wallet_name)} → ${escapeHtml(tr.to_wallet_name)}</p>
            <p class="tx-meta truncate">${escapeHtml(tr.note || 'Transfer antar dompet')} · ${escapeHtml(tr.date_label)}</p>
          </div>
        </div>
        <div class="tx-right">
          <p class="tx-amount tabular text-info">${escapeHtml(formatRupiah(tr.amount))}</p>
          <button type="button" class="tx-action-btn tx-action-btn--danger" data-delete-transfer aria-label="Batalkan transfer">${iconSvg('trash-2', 15)}</button>
        </div>
      `;

      row.querySelector('[data-delete-transfer]').addEventListener('click', async () => {
        const ok = await askConfirm({
          title: 'Batalkan Transfer',
          message: `Batalkan transfer ${formatRupiah(tr.amount)} dari ${tr.from_wallet_name} ke ${tr.to_wallet_name}?`,
          confirmLabel: 'Batalkan',
          danger: true,
        });
        if (!ok) return;

        try {
          await apiRequest(`/api/transfers/${tr.id}`, { method: 'DELETE' });
          showToast('Transfer dibatalkan.');
          window.dispatchEvent(new CustomEvent('kasku:data-changed'));
        } catch (err) {
          showToast(err.message || 'Gagal membatalkan transfer.', 'error');
        }
      });

      container.appendChild(row);
    }
  } catch (err) {
    container.innerHTML = `<div class="state-box text-danger">${escapeHtml(err.message || 'Gagal memuat transfer.')}</div>`;
  }
}

export function initTransactionsPage() {
  if (!document.getElementById('txListContainer')) return;

  const monthInput = document.getElementById('txMonthFilter');
  currentMonth = monthInput ? monthInput.value : '';

  document.querySelectorAll('[data-tx-filter]').forEach((btn) => {
    btn.addEventListener('click', () => {
      currentFilter = btn.getAttribute('data-tx-filter') || 'all';
      currentPage = 1;
      document.querySelectorAll('[data-tx-filter]').forEach((b) => {
        b.classList.toggle('is-active', b.getAttribute('data-tx-filter') === currentFilter);
      });
      loadTransactions();
    });
  });

  if (monthInput) {
    monthInput.addEventListener('change', () => {
      currentMonth = monthInput.value;
      currentPage = 1;
      loadTransactions();
    });
  }

  const clearBtn = document.getElementById('txClearMonthBtn');
  if (clearBtn && monthInput) {
    clearBtn.addEventListener('click', () => {
      monthInput.value = '';
      currentMonth = '';
      currentPage = 1;
      loadTransactions();
    });
  }

  const searchInput = document.getElementById('txSearchInput');
  if (searchInput) {
    let timer = null;
    searchInput.addEventListener('input', () => {
      window.clearTimeout(timer);
      timer = window.setTimeout(() => {
        currentSearch = searchInput.value.trim();
        currentPage = 1;
        loadTransactions();
      }, 250);
    });
  }

  const prevBtn = document.getElementById('txPrevPage');
  const nextBtn = document.getElementById('txNextPage');
  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      if (currentPage > 1) {
        currentPage--;
        loadTransactions();
      }
    });
  }
  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      currentPage++;
      loadTransactions();
    });
  }

  loadTransactions();
  loadTransfers();
}
