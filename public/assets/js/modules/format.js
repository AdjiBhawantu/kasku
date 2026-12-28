const idrFormatter = new Intl.NumberFormat('id-ID', {
  maximumFractionDigits: 0,
});

/**
 * AC-DSH-02: Format Rp1.500.000 (tanpa spasi setelah Rp).
 */
export function formatRupiah(amount, withSign = false) {
  const num = Number(amount || 0);
  const abs = Math.abs(Math.round(num));
  const formatted = idrFormatter.format(abs);
  if (num < 0) return `-Rp${formatted}`;
  if (withSign && num > 0) return `+Rp${formatted}`;
  return `Rp${formatted}`;
}

/**
 * AC-CHT-02: Format singkat sumbu Y (Rp500rb, Rp1,5jt).
 */
export function formatShortRupiah(amount) {
  const num = Number(amount || 0);
  const prefix = num < 0 ? '-' : '';
  const abs = Math.abs(num);

  if (abs >= 1_000_000_000) {
    const val = (abs / 1_000_000_000).toFixed(1).replace('.', ',').replace(/,0$/, '');
    return `${prefix}Rp${val}M`;
  }
  if (abs >= 1_000_000) {
    const val = (abs / 1_000_000).toFixed(1).replace('.', ',').replace(/,0$/, '');
    return `${prefix}Rp${val}jt`;
  }
  if (abs >= 1_000) {
    return `${prefix}Rp${Math.round(abs / 1_000)}rb`;
  }
  return `${prefix}Rp${Math.round(abs)}`;
}

export function formatSavingsRatio(ratio) {
  if (ratio === null || ratio === undefined || Number.isNaN(Number(ratio))) {
    return '—';
  }
  return `${Math.round(Number(ratio))}%`;
}

export function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function updateOverbudgetBadges(count) {
  const num = Number(count || 0);
  const sidebarBadge = document.getElementById('sidebarOverbudgetBadge');
  const mobileBadge = document.getElementById('mobileOverbudgetBadge');

  for (const el of [sidebarBadge, mobileBadge]) {
    if (!el) continue;
    el.textContent = String(num);
    el.classList.toggle('hidden', num <= 0);
  }
}
