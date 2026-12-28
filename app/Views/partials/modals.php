<?php
declare(strict_types=1);
/** @var list<array<string, mixed>> $wallets */
/** @var string $todayDate */
?>
<!-- Modal: Tambah / Ubah Transaksi -->
<div id="txModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="txModalTitle">
  <div class="modal-panel">
    <div class="modal-header">
      <h2 id="txModalTitle" class="modal-title">Catat Transaksi</h2>
      <button type="button" class="btn-icon" data-close-modal="txModal" aria-label="Tutup modal">
        <span data-icon="x" data-size="20"></span>
      </button>
    </div>

    <form id="txForm" class="form-stack" novalidate>
      <input type="hidden" id="txIdInput" value="">
      <input type="hidden" id="txTypeInput" value="expense">

      <div class="segmented segmented--full" role="group" aria-label="Jenis transaksi">
        <button type="button" data-tx-type="expense" class="segmented-btn is-active">Pengeluaran</button>
        <button type="button" data-tx-type="income" class="segmented-btn">Pemasukan</button>
      </div>

      <div class="field">
        <label for="txAmount" class="field-label">Nominal (Rp)</label>
        <input id="txAmount" name="amount" type="number" inputmode="numeric" min="1" max="999999999999" step="1" class="input tabular" placeholder="Contoh: 45000" required>
        <p class="field-error" data-error-for="amount"></p>
      </div>

      <div class="form-row-2">
        <div class="field">
          <label for="txWallet" class="field-label">Sumber Dana</label>
          <select id="txWallet" name="wallet_id" class="select" required>
            <?php foreach ($wallets as $w): ?>
              <option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="field-error" data-error-for="wallet_id"></p>
        </div>

        <div class="field">
          <label for="txCategory" class="field-label">Kategori</label>
          <select id="txCategory" name="category_id" class="select" required></select>
          <p class="field-error" data-error-for="category_id"></p>
        </div>
      </div>

      <div class="field">
        <label for="txDate" class="field-label">Tanggal</label>
        <input id="txDate" name="transaction_date" type="date" class="input tabular" value="<?= e($todayDate) ?>" required>
        <p class="field-error" data-error-for="transaction_date"></p>
      </div>

      <div class="field">
        <label for="txNote" class="field-label">Catatan</label>
        <input id="txNote" name="note" type="text" maxlength="255" class="input" placeholder="Contoh: Makan siang atau Pembayaran proyek" required>
        <p class="field-error" data-error-for="note"></p>
      </div>

      <div id="txNegativeWarning" class="alert alert-warning hidden" role="alert"></div>

      <button type="submit" id="txSubmitBtn" class="btn btn-primary btn-block">Simpan transaksi</button>
    </form>
  </div>
</div>

<!-- Modal: Transfer Antar Dompet (FR-TRX-05) -->
<div id="transferModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="transferModalTitle">
  <div class="modal-panel">
    <div class="modal-header">
      <h2 id="transferModalTitle" class="modal-title">Transfer Antar Dompet</h2>
      <button type="button" class="btn-icon" data-close-modal="transferModal" aria-label="Tutup modal">
        <span data-icon="x" data-size="20"></span>
      </button>
    </div>

    <form id="transferForm" class="form-stack" novalidate>
      <p class="section-subtitle">Transfer tidak dihitung sebagai pemasukan atau pengeluaran (misalnya tarik tunai ATM).</p>

      <div class="form-row-2">
        <div class="field">
          <label for="trFrom" class="field-label">Dari Dompet</label>
          <select id="trFrom" name="from_wallet_id" class="select" required>
            <?php foreach ($wallets as $w): ?>
              <option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="field-error" data-error-for="from_wallet_id"></p>
        </div>

        <div class="field">
          <label for="trTo" class="field-label">Ke Dompet</label>
          <select id="trTo" name="to_wallet_id" class="select" required>
            <?php foreach (array_reverse($wallets) as $w): ?>
              <option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="field-error" data-error-for="to_wallet_id"></p>
        </div>
      </div>

      <div class="form-row-2">
        <div class="field">
          <label for="trAmount" class="field-label">Nominal (Rp)</label>
          <input id="trAmount" name="amount" type="number" inputmode="numeric" min="1" step="1" class="input tabular" placeholder="500000" required>
          <p class="field-error" data-error-for="amount"></p>
        </div>
        <div class="field">
          <label for="trDate" class="field-label">Tanggal</label>
          <input id="trDate" name="transfer_date" type="date" class="input tabular" value="<?= e($todayDate) ?>" required>
          <p class="field-error" data-error-for="transfer_date"></p>
        </div>
      </div>

      <div class="field">
        <label for="trNote" class="field-label">Catatan (Opsional)</label>
        <input id="trNote" name="note" type="text" maxlength="255" class="input" placeholder="Contoh: Tarik tunai ATM">
      </div>

      <button type="submit" id="transferSubmitBtn" class="btn btn-primary btn-block">Simpan transfer</button>
    </form>
  </div>
</div>

<!-- Modal: Tambah / Ubah Hutang -->
<div id="debtModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="debtModalTitle">
  <div class="modal-panel">
    <div class="modal-header">
      <h2 id="debtModalTitle" class="modal-title">Catat Hutang Baru</h2>
      <button type="button" class="btn-icon" data-close-modal="debtModal" aria-label="Tutup modal">
        <span data-icon="x" data-size="20"></span>
      </button>
    </div>

    <form id="debtForm" class="form-stack" novalidate>
      <input type="hidden" id="debtIdInput" value="">
      <input type="hidden" id="debtTypeInput" value="loan">

      <div class="segmented segmented--full" role="group" aria-label="Jenis hutang">
        <button type="button" data-debt-type="loan" class="segmented-btn is-active">Pinjaman</button>
        <button type="button" data-debt-type="paylater" class="segmented-btn">Paylater</button>
      </div>

      <p id="debtTypeHint" class="section-subtitle" style="margin:0;">Menambah hutang tidak otomatis menambah saldo dompet.</p>

      <div class="field">
        <label for="debtLender" id="debtLenderLabel" class="field-label">Pemberi Pinjaman / Keterangan</label>
        <input id="debtLender" name="lender_name" type="text" maxlength="120" class="input" placeholder="Contoh: Bank BCA / Pinjaman Fajar" required>
        <p class="field-error" data-error-for="lender_name"></p>
      </div>

      <div class="form-row-2">
        <div class="field" id="debtTotalGroup">
          <label for="debtTotal" class="field-label">Total Biaya Pinjaman (Rp)</label>
          <input id="debtTotal" name="total_amount" type="number" inputmode="numeric" min="1" step="1" class="input tabular" placeholder="6000000">
          <p class="field-error" data-error-for="total_amount"></p>
        </div>

        <div class="field">
          <label for="debtMonthly" id="debtMonthlyLabel" class="field-label">Bayar per Bulan (Rp)</label>
          <input id="debtMonthly" name="monthly_installment" type="number" inputmode="numeric" min="1" max="999999999999" step="1" class="input tabular" placeholder="Contoh: 500000" required>
          <p class="field-error" data-error-for="monthly_installment"></p>
        </div>
      </div>

      <div class="form-row-2">
        <div class="field">
          <label for="debtTenor" id="debtTenorLabel" class="field-label">Tenor Total (bln, opsional)</label>
          <input id="debtTenor" name="tenor_months" type="number" inputmode="numeric" min="1" max="600" step="1" class="input tabular" placeholder="Contoh: 6">
          <p class="field-error" data-error-for="tenor_months"></p>
        </div>

        <div class="field">
          <label for="debtRemainingTenor" class="field-label">Sisa Tenor (bln, opsional)</label>
          <input id="debtRemainingTenor" name="remaining_tenor" type="number" inputmode="numeric" min="0" max="600" step="1" class="input tabular" placeholder="Otomatis = tenor">
          <p class="field-error" data-error-for="remaining_tenor"></p>
        </div>
      </div>

      <div id="paylaterTotalPreview" class="alert alert-primary hidden" role="status">
        <p id="paylaterTotalText" class="tabular" style="font-weight:600;margin:0;">Total Paylater: Rp0</p>
        <p id="paylaterRemainingText" class="section-subtitle tabular" style="margin:2px 0 0;"></p>
      </div>

      <div class="field">
        <label for="debtDueDay" class="field-label">Tanggal Jatuh Tempo Tiap Bulan (1–31)</label>
        <input id="debtDueDay" name="due_day" type="number" inputmode="numeric" min="1" max="31" step="1" class="input tabular" placeholder="Contoh: 25" required>
        <p class="section-subtitle" style="margin:0;">Jatuh tempo otomatis mengikuti bulan berjalan / berikutnya.</p>
        <p class="field-error" data-error-for="due_day"></p>
      </div>

      <div class="field">
        <label for="debtNote" class="field-label">Catatan (Opsional)</label>
        <input id="debtNote" name="note" type="text" maxlength="255" class="input" placeholder="Keterangan tambahan">
        <p class="field-error" data-error-for="note"></p>
      </div>

      <button type="submit" id="debtSubmitBtn" class="btn btn-primary btn-block">Simpan hutang</button>
    </form>
  </div>
</div>

<!-- Modal: Bayar Cicilan / Tandai Lunas -->
<div id="payDebtModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="payDebtModalTitle">
  <div class="modal-panel">
    <div class="modal-header">
      <h2 id="payDebtModalTitle" class="modal-title">Bayar Cicilan Hutang</h2>
      <button type="button" class="btn-icon" data-close-modal="payDebtModal" aria-label="Tutup modal">
        <span data-icon="x" data-size="20"></span>
      </button>
    </div>

    <form id="payDebtForm" class="form-stack" novalidate>
      <input type="hidden" id="payDebtId" value="">
      <input type="hidden" id="payDebtFullFlag" value="0">

      <div class="alert">
        <p id="payDebtSummary" style="font-weight:600;color:var(--color-text);"></p>
        <p id="payDebtRemainingLabel" class="tabular" style="margin-top:2px;"></p>
      </div>

      <div class="field" id="payAmountGroup">
        <label for="payAmount" class="field-label">Nominal Cicilan (Rp)</label>
        <input id="payAmount" name="amount" type="number" inputmode="numeric" min="1" step="1" class="input tabular" placeholder="Masukkan nominal">
        <p class="field-error" data-error-for="amount"></p>
      </div>

      <div class="field hidden" id="payInstallmentsGroup">
        <label for="payInstallments" class="field-label">Tenor Dibayar (bulan)</label>
        <input id="payInstallments" name="installments_paid" type="number" inputmode="numeric" min="1" max="600" step="1" class="input tabular" value="1">
        <p id="payInstallmentsHint" class="section-subtitle" style="margin:0;"></p>
        <p class="field-error" data-error-for="installments_paid"></p>
      </div>

      <div class="field">
        <label for="payDate" class="field-label">Tanggal Pembayaran</label>
        <input id="payDate" name="paid_at" type="date" class="input tabular" value="<?= e($todayDate) ?>" required>
        <p class="field-error" data-error-for="paid_at"></p>
      </div>

      <label class="checkbox-row">
        <input id="payRecordExpense" type="checkbox" checked>
        <span>Catat juga sebagai pengeluaran di dompet</span>
      </label>

      <div class="field" id="payWalletGroup">
        <label for="payWallet" class="field-label">Bayar Dari Dompet</label>
        <select id="payWallet" name="wallet_id" class="select">
          <?php foreach ($wallets as $w): ?>
            <option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <p class="field-error" data-error-for="wallet_id"></p>
      </div>

      <button type="submit" id="payDebtSubmitBtn" class="btn btn-primary btn-block">Simpan pembayaran</button>
    </form>
  </div>
</div>

<!-- Modal: Konfirmasi Umum -->
<div id="confirmModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle">
  <div class="modal-panel" style="max-width:400px;">
    <div class="modal-header">
      <h2 id="confirmModalTitle" class="modal-title">Konfirmasi</h2>
      <button type="button" class="btn-icon" data-close-modal="confirmModal" aria-label="Tutup modal">
        <span data-icon="x" data-size="20"></span>
      </button>
    </div>
    <p id="confirmModalMessage" class="section-subtitle" style="font-size:0.875rem;color:var(--color-text-secondary);"></p>
    <div style="display:flex;gap:8px;justify-content:flex-end;">
      <button type="button" class="btn btn-secondary" data-close-modal="confirmModal">Batal</button>
      <button type="button" id="confirmModalOkBtn" class="btn btn-danger">Ya, lanjutkan</button>
    </div>
  </div>
</div>
