import { hydrateIcons } from '../vendor/icons.js';
import { apiRequest, apiUrl, getBoot } from './api.js';
import { initBudgetsPage, loadBudgets } from './modules/budget.js';
import { initDashboardPage, loadDashboard } from './modules/dashboard.js';
import { initDebtsPage, loadDebts, setDebtSearch } from './modules/debt.js';
import { escapeHtml, formatRupiah, updateOverbudgetBadges } from './modules/format.js';
import { askConfirm, clearFormErrors, closeModal, initModalBindings, openModal, showFormErrors } from './modules/modal.js';
import { initSettingsPage } from './modules/settings.js';
import { initThemeAndSidebar } from './modules/theme.js';
import { showToast } from './modules/toast.js';
import { initTransactionsPage, loadTransactions, loadTransfers, setTransactionSearch } from './modules/transaction.js';

const boot = getBoot();
let categories = Array.isArray(boot.categories) ? boot.categories : [];

function populateTxCategories(type, selectedId = null) {
  const select = document.getElementById('txCategory');
  if (!select) return;
  const filtered = categories.filter((c) => c.type === type);
  select.innerHTML = filtered
    .map((c) => `<option value="${Number(c.id)}"${Number(selectedId) === Number(c.id) ? ' selected' : ''}>${escapeHtml(c.name)}</option>`)
    .join('');

  document.querySelectorAll('[data-tx-type]').forEach((btn) => {
    btn.classList.toggle('is-active', btn.getAttribute('data-tx-type') === type);
  });
}

function refreshActivePage() {
  const page = boot.activePage;
  if (page === 'dashboard') loadDashboard();
  if (page === 'transaksi') {
    loadTransactions();
    loadTransfers();
  }
  if (page === 'anggaran') loadBudgets();
  if (page === 'hutang') loadDebts();
}

async function refreshOverbudgetBadge() {
  try {
    const data = await apiRequest(`/api/budgets?month=${encodeURIComponent(boot.currentMonth)}`);
    updateOverbudgetBadges(data.overbudget_count);
  } catch {
    // Abaikan jika gagal
  }
}

function openCreateTxModal() {
  const form = document.getElementById('txForm');
  if (!form) return;
  clearFormErrors(form);
  form.reset();
  document.getElementById('txIdInput').value = '';
  document.getElementById('txTypeInput').value = 'expense';
  document.getElementById('txDate').value = boot.todayDate;
  document.getElementById('txModalTitle').textContent = 'Catat Transaksi';
  document.getElementById('txSubmitBtn').textContent = 'Simpan transaksi';
  document.getElementById('txNegativeWarning').classList.add('hidden');
  populateTxCategories('expense');
  openModal('txModal');
}

function openEditTxModal(tx) {
  const form = document.getElementById('txForm');
  if (!form) return;
  clearFormErrors(form);
  document.getElementById('txIdInput').value = String(tx.id);
  document.getElementById('txTypeInput').value = tx.type;
  document.getElementById('txAmount').value = String(tx.amount);
  document.getElementById('txWallet').value = String(tx.wallet_id);
  document.getElementById('txDate').value = tx.transaction_date;
  document.getElementById('txNote').value = tx.note;
  document.getElementById('txModalTitle').textContent = 'Ubah Transaksi';
  document.getElementById('txSubmitBtn').textContent = 'Simpan perubahan';
  document.getElementById('txNegativeWarning').classList.add('hidden');
  populateTxCategories(tx.type, tx.category_id);
  openModal('txModal');
}

function applyDebtTypeUI(debtType) {
  const isPaylater = debtType === 'paylater';
  document.getElementById('debtTypeInput').value = isPaylater ? 'paylater' : 'loan';

  document.querySelectorAll('[data-debt-type]').forEach((btn) => {
    btn.classList.toggle('is-active', btn.getAttribute('data-debt-type') === (isPaylater ? 'paylater' : 'loan'));
  });

  const totalGroup = document.getElementById('debtTotalGroup');
  const totalInput = document.getElementById('debtTotal');
  const lenderLabel = document.getElementById('debtLenderLabel');
  const lenderInput = document.getElementById('debtLender');
  const tenorLabel = document.getElementById('debtTenorLabel');
  const tenorInput = document.getElementById('debtTenor');
  const monthlyLabel = document.getElementById('debtMonthlyLabel');
  const hint = document.getElementById('debtTypeHint');

  if (isPaylater) {
    totalGroup.classList.add('hidden');
    totalInput.required = false;
    lenderLabel.textContent = 'Penyedia Paylater / Keterangan';
    lenderInput.placeholder = 'Contoh: SPayLater / GoPayLater';
    monthlyLabel.textContent = 'Total Bayar / Bulan (Rp)';
    tenorLabel.textContent = 'Tenor Total (bln)';
    tenorInput.required = true;
    hint.textContent = 'Total hutang Paylater otomatis dihitung dari bayar per bulan × tenor.';
  } else {
    totalGroup.classList.remove('hidden');
    totalInput.required = true;
    lenderLabel.textContent = 'Pemberi Pinjaman / Keterangan';
    lenderInput.placeholder = 'Contoh: Bank BCA / Pinjaman Fajar';
    monthlyLabel.textContent = 'Bayar per Bulan (Rp)';
    tenorLabel.textContent = 'Tenor Total (bln, opsional)';
    tenorInput.required = false;
    hint.textContent = 'Lampirkan total biaya pinjaman, bayar bulanan, dan tanggal jatuh tempo tiap bulan.';
  }

  updatePaylaterPreview();
}

function updatePaylaterPreview() {
  const preview = document.getElementById('paylaterTotalPreview');
  const totalText = document.getElementById('paylaterTotalText');
  const remText = document.getElementById('paylaterRemainingText');
  if (!preview || !totalText || !remText) return;

  const isPaylater = document.getElementById('debtTypeInput').value === 'paylater';
  if (!isPaylater) {
    preview.classList.add('hidden');
    return;
  }

  const monthly = Math.floor(Number(document.getElementById('debtMonthly').value || 0));
  const tenor = Math.floor(Number(document.getElementById('debtTenor').value || 0));
  const remRaw = document.getElementById('debtRemainingTenor').value.trim();
  const remTenor = remRaw === '' ? tenor : Math.floor(Number(remRaw));

  if (monthly > 0 && tenor > 0) {
    const total = monthly * tenor;
    const remAmount = remTenor > 0 && remTenor <= tenor ? monthly * remTenor : total;
    totalText.textContent = `Total hutang Paylater: ${formatRupiah(total)} (${tenor} × ${formatRupiah(monthly)})`;
    remText.textContent = remTenor < tenor
      ? `Sisa hutang awal untuk ${remTenor} bulan tersisa: ${formatRupiah(remAmount)}`
      : `Sisa tenor awal: ${tenor} bulan`;
    preview.classList.remove('hidden');
  } else {
    preview.classList.add('hidden');
  }
}

function openCreateDebtModal() {
  const form = document.getElementById('debtForm');
  if (!form) return;
  clearFormErrors(form);
  form.reset();
  document.getElementById('debtIdInput').value = '';
  document.getElementById('debtTenor').value = '';
  document.getElementById('debtRemainingTenor').value = '';
  document.getElementById('debtMonthly').value = '';
  document.getElementById('debtDueDay').value = String(new Date().getDate());
  document.getElementById('debtModalTitle').textContent = 'Catat Hutang Baru';
  document.getElementById('debtSubmitBtn').textContent = 'Simpan hutang';
  applyDebtTypeUI('loan');
  openModal('debtModal');
}

function openEditDebtModal(debt) {
  const form = document.getElementById('debtForm');
  if (!form) return;
  clearFormErrors(form);
  document.getElementById('debtIdInput').value = String(debt.id);
  document.getElementById('debtLender').value = debt.lender_name;
  document.getElementById('debtTotal').value = String(debt.total_amount);
  document.getElementById('debtDueDay').value = String(debt.due_day || 1);
  document.getElementById('debtNote').value = debt.note || '';
  document.getElementById('debtTenor').value = debt.tenor_months ? String(debt.tenor_months) : '';
  document.getElementById('debtRemainingTenor').value = debt.remaining_tenor !== null && debt.remaining_tenor !== undefined ? String(debt.remaining_tenor) : '';
  document.getElementById('debtMonthly').value = debt.monthly_installment ? String(debt.monthly_installment) : '';
  document.getElementById('debtModalTitle').textContent = 'Ubah Hutang';
  document.getElementById('debtSubmitBtn').textContent = 'Simpan perubahan';
  applyDebtTypeUI(debt.debt_type === 'paylater' ? 'paylater' : 'loan');
  openModal('debtModal');
}

function openPayDebtModal(debt, full = false) {
  const form = document.getElementById('payDebtForm');
  if (!form) return;
  clearFormErrors(form);
  document.getElementById('payDebtId').value = String(debt.id);
  document.getElementById('payDebtFullFlag').value = full ? '1' : '0';
  document.getElementById('payDebtModalTitle').textContent = full ? 'Tandai Hutang Lunas' : 'Bayar Cicilan Hutang';
  document.getElementById('payDebtSummary').textContent = debt.lender_name;
  const tenorSuffix = debt.tenor_months ? ` · Sisa tenor ${Number(debt.remaining_tenor ?? 0)}/${Number(debt.tenor_months)} bln` : '';
  document.getElementById('payDebtRemainingLabel').textContent = `Sisa saat ini: ${formatRupiah(debt.remaining_amount)}${tenorSuffix}`;
  document.getElementById('payDate').value = boot.todayDate;

  const amountGroup = document.getElementById('payAmountGroup');
  const amountInput = document.getElementById('payAmount');
  const instGroup = document.getElementById('payInstallmentsGroup');
  const instInput = document.getElementById('payInstallments');
  const instHint = document.getElementById('payInstallmentsHint');

  if (full) {
    amountGroup.classList.add('hidden');
    amountInput.value = String(debt.remaining_amount);
    if (instGroup) instGroup.classList.add('hidden');
  } else {
    amountGroup.classList.remove('hidden');
    const suggested = debt.monthly_installment ? Math.min(debt.monthly_installment, debt.remaining_amount) : '';
    amountInput.value = suggested ? String(suggested) : '';
    amountInput.max = String(debt.remaining_amount);
    if (instGroup && debt.tenor_months) {
      instGroup.classList.remove('hidden');
      instInput.value = '1';
      instInput.max = String(Math.max(1, Number(debt.remaining_tenor ?? debt.tenor_months)));
      if (instHint) {
        instHint.textContent = `Akan mengurangi sisa tenor (saat ini ${Number(debt.remaining_tenor ?? 0)} bln).`;
      }
    } else if (instGroup) {
      instGroup.classList.add('hidden');
    }
  }

  document.getElementById('payRecordExpense').checked = true;
  document.getElementById('payWalletGroup').classList.remove('hidden');
  openModal('payDebtModal');
}

function initGlobalForms() {
  document.querySelectorAll('[data-open-tx-modal]').forEach((btn) => {
    btn.addEventListener('click', openCreateTxModal);
  });
  document.querySelectorAll('[data-open-debt-modal]').forEach((btn) => {
    btn.addEventListener('click', openCreateDebtModal);
  });
  document.querySelectorAll('[data-open-transfer-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const form = document.getElementById('transferForm');
      if (form) {
        clearFormErrors(form);
        form.reset();
        document.getElementById('trDate').value = boot.todayDate;
      }
      openModal('transferModal');
    });
  });

  document.querySelectorAll('[data-tx-type]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const type = btn.getAttribute('data-tx-type');
      document.getElementById('txTypeInput').value = type;
      populateTxCategories(type);
    });
  });

  // Submit Transaksi (dengan proteksi double submit AC-TRX-04 & konfirmasi saldo negatif BR-10)
  const txForm = document.getElementById('txForm');
  if (txForm) {
    let txSubmitting = false;
    const submitTx = async (confirmNegative = false) => {
      if (txSubmitting) return;
      txSubmitting = true;
      const btn = document.getElementById('txSubmitBtn');
      btn.disabled = true;
      clearFormErrors(txForm);

      const id = document.getElementById('txIdInput').value;
      const payload = {
        type: document.getElementById('txTypeInput').value,
        amount: Math.floor(Number(document.getElementById('txAmount').value)),
        wallet_id: Number(document.getElementById('txWallet').value),
        category_id: Number(document.getElementById('txCategory').value),
        transaction_date: document.getElementById('txDate').value,
        note: document.getElementById('txNote').value.trim(),
        confirm_negative: confirmNegative,
      };

      try {
        if (id) {
          await apiRequest(`/api/transactions/${id}`, { method: 'PUT', body: payload });
          showToast('Transaksi berhasil diperbarui.');
        } else {
          await apiRequest('/api/transactions', { method: 'POST', body: payload });
          showToast('Transaksi berhasil disimpan.');
        }
        closeModal('txModal');
        await refreshOverbudgetBadge();
        refreshActivePage();
      } catch (err) {
        if (err.code === 'NEGATIVE_BALANCE_WARNING') {
          txSubmitting = false;
          btn.disabled = false;
          const ok = await askConfirm({
            title: 'Peringatan Saldo Negatif',
            message: err.message,
            confirmLabel: 'Tetap simpan',
            danger: false,
          });
          if (ok) await submitTx(true);
          return;
        }
        if (err.fields && Object.keys(err.fields).length > 0) {
          showFormErrors(txForm, err.fields);
        } else {
          showToast(err.message || 'Gagal menyimpan transaksi.', 'error');
        }
      } finally {
        txSubmitting = false;
        btn.disabled = false;
      }
    };

    txForm.addEventListener('submit', (e) => {
      e.preventDefault();
      submitTx(false);
    });
  }

  // Submit Transfer Antar Dompet (FR-TRX-05)
  const transferForm = document.getElementById('transferForm');
  if (transferForm) {
    let trSubmitting = false;
    const submitTransfer = async (confirmNegative = false) => {
      if (trSubmitting) return;
      trSubmitting = true;
      const btn = document.getElementById('transferSubmitBtn');
      btn.disabled = true;
      clearFormErrors(transferForm);

      const payload = {
        from_wallet_id: Number(document.getElementById('trFrom').value),
        to_wallet_id: Number(document.getElementById('trTo').value),
        amount: Math.floor(Number(document.getElementById('trAmount').value)),
        transfer_date: document.getElementById('trDate').value,
        note: document.getElementById('trNote').value.trim(),
        confirm_negative: confirmNegative,
      };

      try {
        await apiRequest('/api/transfers', { method: 'POST', body: payload });
        showToast('Transfer antar dompet berhasil disimpan.');
        closeModal('transferModal');
        refreshActivePage();
      } catch (err) {
        if (err.code === 'NEGATIVE_BALANCE_WARNING') {
          trSubmitting = false;
          btn.disabled = false;
          const ok = await askConfirm({
            title: 'Peringatan Saldo Negatif',
            message: err.message,
            confirmLabel: 'Tetap transfer',
            danger: false,
          });
          if (ok) await submitTransfer(true);
          return;
        }
        if (err.fields && Object.keys(err.fields).length > 0) {
          showFormErrors(transferForm, err.fields);
        } else {
          showToast(err.message || 'Gagal menyimpan transfer.', 'error');
        }
      } finally {
        trSubmitting = false;
        btn.disabled = false;
      }
    };

    transferForm.addEventListener('submit', (e) => {
      e.preventDefault();
      submitTransfer(false);
    });
  }

  // Submit Hutang (Pinjaman / Paylater)
  document.querySelectorAll('[data-debt-type]').forEach((btn) => {
    btn.addEventListener('click', () => {
      applyDebtTypeUI(btn.getAttribute('data-debt-type'));
    });
  });

  ['debtTotal', 'debtTenor', 'debtRemainingTenor', 'debtMonthly'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', updatePaylaterPreview);
  });

  const debtForm = document.getElementById('debtForm');
  if (debtForm) {
    let debtSubmitting = false;
    debtForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (debtSubmitting) return;
      debtSubmitting = true;
      const btn = document.getElementById('debtSubmitBtn');
      btn.disabled = true;
      clearFormErrors(debtForm);

      const id = document.getElementById('debtIdInput').value;
      const debtType = document.getElementById('debtTypeInput').value;
      const totalRaw = document.getElementById('debtTotal').value.trim();
      const tenorRaw = document.getElementById('debtTenor').value.trim();
      const remTenorRaw = document.getElementById('debtRemainingTenor').value.trim();
      const monthlyRaw = document.getElementById('debtMonthly').value.trim();
      const dueDayRaw = document.getElementById('debtDueDay').value.trim();

      const payload = {
        debt_type: debtType,
        lender_name: document.getElementById('debtLender').value.trim(),
        total_amount: debtType === 'paylater' || totalRaw === '' ? null : Math.floor(Number(totalRaw)),
        monthly_installment: monthlyRaw === '' ? null : Math.floor(Number(monthlyRaw)),
        tenor_months: tenorRaw === '' ? null : Math.floor(Number(tenorRaw)),
        remaining_tenor: remTenorRaw === '' ? null : Math.floor(Number(remTenorRaw)),
        due_day: dueDayRaw === '' ? null : Math.floor(Number(dueDayRaw)),
        note: document.getElementById('debtNote').value.trim(),
      };

      try {
        if (id) {
          await apiRequest(`/api/debts/${id}`, { method: 'PUT', body: payload });
          showToast('Catatan hutang diperbarui.');
        } else {
          await apiRequest('/api/debts', { method: 'POST', body: payload });
          showToast('Hutang baru berhasil dicatat.');
        }
        closeModal('debtModal');
        refreshActivePage();
      } catch (err) {
        if (err.fields && Object.keys(err.fields).length > 0) {
          showFormErrors(debtForm, err.fields);
        } else {
          showToast(err.message || 'Gagal menyimpan hutang.', 'error');
        }
      } finally {
        debtSubmitting = false;
        btn.disabled = false;
      }
    });
  }

  // Toggle wallet group in Pay Debt modal
  const payRecordCheck = document.getElementById('payRecordExpense');
  const payWalletGroup = document.getElementById('payWalletGroup');
  if (payRecordCheck && payWalletGroup) {
    payRecordCheck.addEventListener('change', () => {
      payWalletGroup.classList.toggle('hidden', !payRecordCheck.checked);
    });
  }

  // Submit Pembayaran Hutang / Tandai Lunas
  const payDebtForm = document.getElementById('payDebtForm');
  if (payDebtForm) {
    let paySubmitting = false;
    const submitPayment = async (confirmNegative = false) => {
      if (paySubmitting) return;
      paySubmitting = true;
      const btn = document.getElementById('payDebtSubmitBtn');
      btn.disabled = true;
      clearFormErrors(payDebtForm);

      const debtId = document.getElementById('payDebtId').value;
      const payFull = document.getElementById('payDebtFullFlag').value === '1';
      const recordExpense = document.getElementById('payRecordExpense').checked;

      const instEl = document.getElementById('payInstallments');
      const instPaid = instEl && instEl.value.trim() !== '' ? Math.floor(Number(instEl.value)) : 1;

      const payload = {
        pay_full: payFull,
        amount: payFull ? 0 : Math.floor(Number(document.getElementById('payAmount').value)),
        installments_paid: instPaid,
        paid_at: document.getElementById('payDate').value,
        record_expense: recordExpense,
        wallet_id: recordExpense ? Number(document.getElementById('payWallet').value) : null,
        confirm_negative: confirmNegative,
      };

      try {
        await apiRequest(`/api/debts/${debtId}/payments`, { method: 'POST', body: payload });
        showToast(payFull ? 'Hutang ditandai lunas.' : 'Pembayaran cicilan berhasil dicatat.');
        closeModal('payDebtModal');
        await refreshOverbudgetBadge();
        refreshActivePage();
      } catch (err) {
        if (err.code === 'NEGATIVE_BALANCE_WARNING') {
          paySubmitting = false;
          btn.disabled = false;
          const ok = await askConfirm({
            title: 'Peringatan Saldo Negatif',
            message: err.message,
            confirmLabel: 'Tetap bayar',
            danger: false,
          });
          if (ok) await submitPayment(true);
          return;
        }
        if (err.fields && Object.keys(err.fields).length > 0) {
          showFormErrors(payDebtForm, err.fields);
        } else {
          showToast(err.message || 'Gagal mencatat pembayaran hutang.', 'error');
        }
      } finally {
        paySubmitting = false;
        btn.disabled = false;
      }
    };

    payDebtForm.addEventListener('submit', (e) => {
      e.preventDefault();
      submitPayment(false);
    });
  }

  // Global Custom Events
  window.addEventListener('kasku:edit-tx', (e) => openEditTxModal(e.detail));
  window.addEventListener('kasku:edit-debt', (e) => openEditDebtModal(e.detail));
  window.addEventListener('kasku:pay-debt', (e) => openPayDebtModal(e.detail.debt, e.detail.full));
  window.addEventListener('kasku:data-changed', async () => {
    await refreshOverbudgetBadge();
    refreshActivePage();
  });
}

function initGlobalSearch() {
  const input = document.getElementById('globalSearch');
  if (!input) return;

  let timer = null;
  input.addEventListener('input', () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
      const q = input.value.trim();
      if (boot.activePage === 'dashboard') {
        loadDashboard(q);
      } else if (boot.activePage === 'transaksi') {
        setTransactionSearch(q);
      } else if (boot.activePage === 'hutang') {
        setDebtSearch(q);
      }
    }, 260);
  });

  // Ctrl+K / Cmd+K (FR-TRX-02)
  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      input.focus();
      input.select();
    }
  });
}

function registerServiceWorker() {
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register(apiUrl('/sw.js')).catch(() => {
      // SW opsional jika HTTP lokal
    });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  hydrateIcons();
  initThemeAndSidebar();
  initModalBindings();
  initGlobalForms();
  initGlobalSearch();

  initDashboardPage();
  initTransactionsPage();
  initBudgetsPage();
  initDebtsPage();
  initSettingsPage();

  registerServiceWorker();
});
