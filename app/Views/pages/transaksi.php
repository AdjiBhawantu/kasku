<?php
declare(strict_types=1);
/** @var string $currentMonth */
?>
<div class="page-header">
  <div>
    <h1 class="page-title">Riwayat Transaksi</h1>
    <p class="page-subtitle">Filter berdasarkan jenis, dompet, bulan, atau pencarian</p>
  </div>
  <div class="page-header-actions">
    <button type="button" class="btn btn-secondary" data-open-transfer-modal>
      <span data-icon="repeat" data-size="16"></span>
      <span>Transfer Dompet</span>
    </button>
    <button type="button" class="btn btn-primary" data-open-tx-modal>
      <span data-icon="plus" data-size="16"></span>
      <span>Catat transaksi</span>
    </button>
  </div>
</div>

<!-- Filter Bar & Search Mobile -->
<div class="filter-bar">
  <button type="button" data-tx-filter="all" class="chip is-active">Semua</button>
  <button type="button" data-tx-filter="income" class="chip">Pemasukan</button>
  <button type="button" data-tx-filter="expense" class="chip">Pengeluaran</button>
  <button type="button" data-tx-filter="cash" class="chip">Uang Cash</button>
  <button type="button" data-tx-filter="bank" class="chip">Saldo Rekening</button>

  <input id="txMonthFilter" type="month" class="input tabular" style="width:auto;min-height:40px;" value="<?= e($currentMonth) ?>" aria-label="Filter bulan">
  <button type="button" id="txClearMonthBtn" class="btn btn-secondary btn-sm">Semua bulan</button>
</div>

<div class="field" style="max-width:420px;">
  <label for="txSearchInput" class="sr-only">Cari catatan atau kategori</label>
  <input id="txSearchInput" type="search" class="input" placeholder="Cari catatan atau kategori transaksi...">
</div>

<section class="card">
  <div id="txListContainer" class="tx-list">
    <div class="state-box">Memuat transaksi...</div>
  </div>
  <div id="txPagination" class="pagination hidden">
    <span id="txPageInfo" class="tabular"></span>
    <div class="pagination-controls">
      <button type="button" id="txPrevPage" class="btn btn-secondary btn-sm">Sebelumnya</button>
      <button type="button" id="txNextPage" class="btn btn-secondary btn-sm">Berikutnya</button>
    </div>
  </div>
</section>

<!-- Riwayat Transfer Antar Dompet (FR-TRX-05) -->
<section class="card">
  <div class="card-header" style="margin-bottom:var(--space-3);">
    <div>
      <h2 class="section-title">Riwayat Transfer Antar Dompet</h2>
      <p class="section-subtitle">Perpindahan saldo tunai dan rekening tanpa mengubah total dana</p>
    </div>
  </div>
  <div id="transferListContainer" class="tx-list">
    <div class="state-box">Memuat riwayat transfer...</div>
  </div>
</section>
