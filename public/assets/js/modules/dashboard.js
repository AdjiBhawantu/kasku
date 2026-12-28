import { apiRequest, apiUrl } from '../api.js';
import { iconSvg } from '../../vendor/icons.js';
import { renderCashflowChart } from './chart.js';
import { escapeHtml, formatRupiah, formatSavingsRatio, updateOverbudgetBadges } from './format.js';

let chartRange = 'weekly';
let watchTab = 'budget';
let lastDashboardData = null;

function createTxRowElement(tx) {
  const isInc = tx.type === 'income';
  const row = document.createElement('div');
  row.className = 'tx-row';
  row.innerHTML = `
    <div class="tx-main">
      <span class="tx-icon ${isInc ? 'kpi-icon--primary' : 'kpi-icon--danger'}">
        ${iconSvg(isInc ? 'arrow-down-left' : 'arrow-up-right', 18)}
      </span>
      <div class="min-w-0">
        <p class="tx-title truncate">${escapeHtml(tx.note)}</p>
        <p class="tx-meta truncate">${escapeHtml(tx.category_name)} · ${escapeHtml(tx.wallet_name)} · ${escapeHtml(tx.date_label)}</p>
      </div>
    </div>
    <div class="tx-right">
      <p class="tx-amount tabular ${isInc ? 'text-primary' : ''}">${isInc ? '+' : '-'}${escapeHtml(formatRupiah(tx.amount))}</p>
    </div>
  `;
  return row;
}

function renderWatchlist(data) {
  const body = document.getElementById('watchlistBody');
  const link = document.getElementById('watchlistActionLink');
  if (!body || !data) return;

  body.innerHTML = '';

  if (watchTab === 'budget') {
    if (link) {
      link.textContent = 'Kelola semua anggaran';
      link.setAttribute('href', apiUrl('/anggaran'));
    }

    const items = Array.isArray(data.top_budgets) ? data.top_budgets : [];
    if (items.length === 0) {
      body.innerHTML = '<div class="state-box" style="padding:24px 8px;">Belum ada batas anggaran diatur bulan ini.</div>';
      return;
    }

    for (const item of items) {
      const width = Math.min(100, Number(item.percentage || 0));
      const fillClass = item.status === 'overbudget'
        ? 'progress-fill--overbudget'
        : item.status === 'warning'
          ? 'progress-fill--warning'
          : 'progress-fill--safe';
      const textClass = item.status === 'overbudget'
        ? 'text-danger'
        : item.status === 'warning'
          ? 'text-warning'
          : 'text-secondary';

      const div = document.createElement('div');
      div.className = 'progress-item';
      div.innerHTML = `
        <div class="progress-row">
          <span style="font-weight:500;" class="truncate">${escapeHtml(item.category_name)}</span>
          <span class="tabular ${textClass}" style="font-weight:600;flex-shrink:0;">${item.percentage}% · ${escapeHtml(item.status_label)}</span>
        </div>
        <div class="progress-track">
          <div class="progress-fill ${fillClass}" style="width:${width}%;"></div>
        </div>
        <div class="progress-row text-muted tabular">
          <span>Terpakai ${escapeHtml(formatRupiah(item.spent_amount))}</span>
          <span>Batas ${escapeHtml(formatRupiah(item.limit_amount))}</span>
        </div>
      `;
      body.appendChild(div);
    }
  } else {
    if (link) {
      link.textContent = 'Kelola semua hutang';
      link.setAttribute('href', apiUrl('/hutang'));
    }

    const debts = Array.isArray(data.active_debts) ? data.active_debts : [];
    if (debts.length === 0) {
      body.innerHTML = '<div class="state-box" style="padding:24px 8px;">Tidak ada hutang aktif.</div>';
      return;
    }

    for (const d of debts) {
      const div = document.createElement('div');
      div.className = 'debt-mini-item';
      const flagHtml = d.due_flag_label
        ? `<span class="badge ${d.due_flag === 'overdue' ? 'badge-danger' : 'badge-warning'}" style="margin-top:4px;">${escapeHtml(d.due_flag_label)}</span>`
        : '';
      const typeBadge = `<span class="badge ${d.debt_type === 'paylater' ? 'badge-info' : 'badge-muted'}" style="margin-right:4px;">${escapeHtml(d.debt_type_label || 'Pinjaman')}</span>`;
      const tenorLine = (d.tenor_months || d.monthly_installment)
        ? `<p class="section-subtitle tabular" style="margin-top:2px;">${d.tenor_months ? `Sisa ${Number(d.remaining_tenor ?? 0)}/${Number(d.tenor_months)} bln` : ''}${d.tenor_months && d.monthly_installment ? ' · ' : ''}${d.monthly_installment ? `${escapeHtml(formatRupiah(d.monthly_installment))}/bln` : ''}</p>`
        : '';
      div.innerHTML = `
        <div class="min-w-0">
          <p style="font-size:0.75rem;font-weight:600;" class="truncate">${typeBadge}${escapeHtml(d.lender_name)}</p>
          <p class="section-subtitle">${d.due_day_label ? escapeHtml(d.due_day_label) + ' · ' : ''}${escapeHtml(d.due_label)}</p>
          ${tenorLine}
          ${flagHtml}
        </div>
        <span class="tabular text-debt" style="font-size:0.8125rem;font-weight:700;flex-shrink:0;">${escapeHtml(formatRupiah(d.remaining_amount))}</span>
      `;
      body.appendChild(div);
    }
  }
}

export async function loadCashflow() {
  try {
    const data = await apiRequest(`/api/cashflow?range=${encodeURIComponent(chartRange)}`);
    renderCashflowChart(data);
  } catch (err) {
    const subtitle = document.getElementById('chartSubtitle');
    if (subtitle) subtitle.textContent = err.message || 'Gagal memuat grafik arus kas.';
  }
}

export async function loadDashboard(search = '') {
  const root = document.getElementById('dashboardRoot');
  if (!root) return;

  const errorBox = document.getElementById('dashboardError');
  if (errorBox) errorBox.classList.add('hidden');

  try {
    const q = search ? `?search=${encodeURIComponent(search)}` : '';
    const data = await apiRequest(`/api/dashboard${q}`);
    lastDashboardData = data;

    const setEl = (id, text) => {
      const el = document.getElementById(id);
      if (el) el.textContent = text;
    };

    setEl('kpiCashValue', formatRupiah(data.cash_balance));
    setEl('kpiBankValue', formatRupiah(data.bank_balance));
    setEl('kpiOverCount', `${data.overbudget_count} Kategori`);

    const overStatus = document.getElementById('kpiOverStatus');
    const overPill = document.getElementById('kpiOverPill');
    if (overStatus) {
      overStatus.textContent = data.overbudget_status;
      overStatus.className = `kpi-delta ${data.overbudget_count > 0 ? 'text-danger' : 'text-primary'}`;
    }
    if (overPill) {
      overPill.textContent = data.overbudget_count > 0 ? 'Melebihi batas' : 'Semua aman';
    }

    setEl('kpiDebtValue', formatRupiah(data.debt_total_remaining));
    setEl('kpiDebtCount', `${data.debt_active_count} aktif`);
    setEl('kpiTotalFunds', formatRupiah(data.available_funds));

    const ratioEl = document.getElementById('kpiSavingsRatio');
    if (ratioEl) {
      const ratioStr = formatSavingsRatio(data.savings_ratio);
      ratioEl.textContent = ratioStr === '—'
        ? 'Rasio tabungan — (belum ada pemasukan)'
        : `Rasio tabungan ${ratioStr} bulan ini`;
      const neg = data.savings_ratio !== null && Number(data.savings_ratio) < 0;
      ratioEl.className = `hero-ratio tabular ${neg ? 'text-danger' : 'text-primary'}`;
    }

    updateOverbudgetBadges(data.overbudget_count);
    renderWatchlist(data);

    const recentList = document.getElementById('recentTxList');
    if (recentList) {
      recentList.innerHTML = '';
      const txs = Array.isArray(data.recent_transactions) ? data.recent_transactions : [];
      if (txs.length === 0) {
        recentList.innerHTML = '<div class="state-box">Belum ada transaksi tercatat. Klik tombol + untuk mencatat transaksi pertama Anda.</div>';
      } else {
        for (const tx of txs) {
          recentList.appendChild(createTxRowElement(tx));
        }
      }
    }

    await loadCashflow();
  } catch (err) {
    if (errorBox) {
      errorBox.textContent = err.message || 'Gagal memuat ringkasan dashboard.';
      errorBox.classList.remove('hidden');
    }
  }
}

export function initDashboardPage() {
  if (!document.getElementById('dashboardRoot')) return;

  document.querySelectorAll('[data-range]').forEach((btn) => {
    btn.addEventListener('click', () => {
      chartRange = btn.getAttribute('data-range') === 'monthly' ? 'monthly' : 'weekly';
      document.querySelectorAll('[data-range]').forEach((b) => {
        const active = b.getAttribute('data-range') === chartRange;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-selected', String(active));
      });
      loadCashflow();
    });
  });

  document.querySelectorAll('[data-watch]').forEach((btn) => {
    btn.addEventListener('click', () => {
      watchTab = btn.getAttribute('data-watch') === 'debt' ? 'debt' : 'budget';
      document.querySelectorAll('[data-watch]').forEach((b) => {
        const active = b.getAttribute('data-watch') === watchTab;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-selected', String(active));
      });
      if (lastDashboardData) renderWatchlist(lastDashboardData);
    });
  });

  loadDashboard();
}
