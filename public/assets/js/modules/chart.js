import { escapeHtml, formatRupiah, formatShortRupiah } from './format.js';

/**
 * Render grafik area pemasukan (emerald) dan garis putus-putus pengeluaran (merah).
 * Sesuai FR-CHT-01, AC-CHT-01, AC-CHT-02, AC-CHT-03.
 */
export function renderCashflowChart(data) {
  const svg = document.getElementById('cashflowChart');
  const tooltip = document.getElementById('chartTooltip');
  const tableBody = document.querySelector('#cashflowTable tbody');
  const subtitle = document.getElementById('chartSubtitle');
  const periodLabel = document.getElementById('reportPeriodLabel');
  const reportIncome = document.getElementById('reportIncome');
  const reportExpense = document.getElementById('reportExpense');
  const reportNet = document.getElementById('reportNet');

  if (!svg || !data) return;

  const buckets = Array.isArray(data.buckets) ? data.buckets : [];
  if (subtitle) subtitle.textContent = data.subtitle || '';
  if (periodLabel) periodLabel.textContent = data.period_label || '';

  const totals = data.totals || { income: 0, expense: 0, net: 0 };
  if (reportIncome) reportIncome.textContent = formatRupiah(totals.income);
  if (reportExpense) reportExpense.textContent = formatRupiah(totals.expense);
  if (reportNet) {
    reportNet.textContent = formatRupiah(totals.net);
    reportNet.className = `report-value tabular truncate ${totals.net >= 0 ? 'text-primary' : 'text-danger'}`;
  }

  // AC-CHT-03: Isi tabel ringkasan untuk pembaca layar
  if (tableBody) {
    tableBody.innerHTML = buckets.map((b) => `
      <tr>
        <td>${escapeHtml(b.full_label || b.label)}</td>
        <td>${escapeHtml(formatRupiah(b.income))}</td>
        <td>${escapeHtml(formatRupiah(b.expense))}</td>
      </tr>
    `).join('');
  }

  if (buckets.length === 0) {
    svg.innerHTML = '';
    return;
  }

  const w = 560;
  const h = 220;
  const padL = 62;
  const padR = 16;
  const padT = 18;
  const padB = 30;
  const plotW = w - padL - padR;
  const plotH = h - padT - padB;

  const rawMax = Math.max(0, ...buckets.flatMap((b) => [Number(b.income || 0), Number(b.expense || 0)]));
  const maxVal = rawMax > 0 ? rawMax * 1.15 : 1000000;

  const xAt = (i) => (buckets.length === 1 ? padL + plotW / 2 : padL + (i / (buckets.length - 1)) * plotW);
  const yAt = (v) => padT + plotH - (Number(v || 0) / maxVal) * plotH;

  const incPoints = buckets.map((b, i) => `${xAt(i).toFixed(1)},${yAt(b.income).toFixed(1)}`).join(' ');
  const expPoints = buckets.map((b, i) => `${xAt(i).toFixed(1)},${yAt(b.expense).toFixed(1)}`).join(' ');
  const areaPath = `M ${xAt(0).toFixed(1)},${(padT + plotH).toFixed(1)} L ${buckets.map((b, i) => `${xAt(i).toFixed(1)},${yAt(b.income).toFixed(1)}`).join(' L ')} L ${xAt(buckets.length - 1).toFixed(1)},${(padT + plotH).toFixed(1)} Z`;

  const ySteps = 4;
  let gridHtml = '';
  for (let s = 0; s <= ySteps; s++) {
    const val = (maxVal / ySteps) * s;
    const y = yAt(val).toFixed(1);
    gridHtml += `<line x1="${padL}" y1="${y}" x2="${w - padR}" y2="${y}" stroke="var(--color-border)" stroke-dasharray="3 4" />`;
    gridHtml += `<text x="${padL - 10}" y="${Number(y) + 4}" text-anchor="end" fill="var(--color-text-muted)" font-size="11" style="font-variant-numeric:tabular-nums;">${escapeHtml(formatShortRupiah(val))}</text>`;
  }

  const xLabels = buckets.map((b, i) =>
    `<text x="${xAt(i).toFixed(1)}" y="${h - 8}" text-anchor="middle" fill="var(--color-text-muted)" font-size="11">${escapeHtml(b.label)}</text>`
  ).join('');

  const incDots = buckets.map((b, i) =>
    `<circle cx="${xAt(i).toFixed(1)}" cy="${yAt(b.income).toFixed(1)}" r="3.5" fill="var(--color-primary)" stroke="var(--color-surface)" stroke-width="2" />`
  ).join('');

  const expDots = buckets.map((b, i) =>
    `<circle cx="${xAt(i).toFixed(1)}" cy="${yAt(b.expense).toFixed(1)}" r="3" fill="var(--color-danger)" stroke="var(--color-surface)" stroke-width="1.5" />`
  ).join('');

  const hitWidth = plotW / Math.max(1, buckets.length);
  const hitAreas = buckets.map((b, i) => {
    const x = Math.max(padL, xAt(i) - hitWidth / 2);
    return `<rect data-bucket-idx="${i}" x="${x.toFixed(1)}" y="${padT}" width="${hitWidth.toFixed(1)}" height="${plotH}" fill="transparent" style="cursor:pointer;" />`;
  }).join('');

  svg.innerHTML = `
    <defs>
      <linearGradient id="kaskuIncGrad" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" stop-color="#10B981" stop-opacity="0.32" />
        <stop offset="100%" stop-color="#10B981" stop-opacity="0.02" />
      </linearGradient>
    </defs>
    ${gridHtml}
    <path d="${areaPath}" fill="url(#kaskuIncGrad)" />
    <polyline points="${incPoints}" fill="none" stroke="var(--color-primary)" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />
    <polyline points="${expPoints}" fill="none" stroke="var(--color-danger)" stroke-width="2" stroke-dasharray="5 4" stroke-linejoin="round" stroke-linecap="round" />
    ${incDots}
    ${expDots}
    ${xLabels}
    ${hitAreas}
  `;

  if (tooltip) {
    const showTip = (idx, clientX) => {
      const b = buckets[idx];
      if (!b) return;
      tooltip.innerHTML = `
        <div style="font-weight:600;margin-bottom:4px;">${escapeHtml(b.full_label || b.label)}</div>
        <div style="color:var(--color-primary);">Masuk: ${escapeHtml(formatRupiah(b.income))}</div>
        <div style="color:var(--color-danger);">Keluar: ${escapeHtml(formatRupiah(b.expense))}</div>
      `;
      const rect = svg.getBoundingClientRect();
      const left = Math.min(Math.max(8, clientX - rect.left - 60), Math.max(8, rect.width - 170));
      tooltip.style.left = `${left}px`;
      tooltip.style.top = '8px';
      tooltip.classList.add('is-visible');
    };

    svg.querySelectorAll('[data-bucket-idx]').forEach((rectEl) => {
      rectEl.addEventListener('mouseenter', (e) => {
        showTip(Number(rectEl.getAttribute('data-bucket-idx')), e.clientX);
      });
      rectEl.addEventListener('mousemove', (e) => {
        showTip(Number(rectEl.getAttribute('data-bucket-idx')), e.clientX);
      });
      rectEl.addEventListener('click', (e) => {
        showTip(Number(rectEl.getAttribute('data-bucket-idx')), e.clientX);
      });
    });

    svg.addEventListener('mouseleave', () => {
      tooltip.classList.remove('is-visible');
    });
  }
}
