<?php declare(strict_types=1); ?>
<section id="dashboardRoot" aria-label="Ringkasan keuangan">
  <div id="dashboardError" class="alert alert-danger hidden" role="alert"></div>

  <!-- Row 1: 4 KPI Cards + 1 Hero Card (12-col bento desktop, 4-col tablet, 2-col mobile) -->
  <div class="kpi-grid" style="margin-bottom:var(--space-4);">
    <!-- KPI 1: Uang Cash (FR-DSH-01) -->
    <article class="kpi-card">
      <div class="kpi-top">
        <span class="kpi-icon kpi-icon--primary" data-icon="banknote" data-size="18"></span>
        <span class="kpi-delta text-primary">Aktif</span>
      </div>
      <div class="min-w-0">
        <p id="kpiCashValue" class="kpi-value tabular truncate">Rp0</p>
        <p class="kpi-label">Uang Cash</p>
      </div>
      <div><span class="pill">Dompet tunai</span></div>
    </article>

    <!-- KPI 2: Saldo Rekening (FR-DSH-02) -->
    <article class="kpi-card">
      <div class="kpi-top">
        <span class="kpi-icon kpi-icon--info" data-icon="credit-card" data-size="18"></span>
        <span class="kpi-delta text-info">Aktif</span>
      </div>
      <div class="min-w-0">
        <p id="kpiBankValue" class="kpi-value tabular truncate">Rp0</p>
        <p class="kpi-label">Saldo Rekening</p>
      </div>
      <div><span class="pill">Bank &amp; E-Wallet</span></div>
    </article>

    <!-- KPI 3: Overbudget (FR-DSH-03, BR-06) -->
    <article class="kpi-card">
      <div class="kpi-top">
        <span class="kpi-icon kpi-icon--warning" data-icon="flame" data-size="18"></span>
        <span id="kpiOverStatus" class="kpi-delta text-primary">Aman</span>
      </div>
      <div class="min-w-0">
        <p id="kpiOverCount" class="kpi-value tabular truncate">0 Kategori</p>
        <p class="kpi-label">Overbudget</p>
      </div>
      <div><span id="kpiOverPill" class="pill">Semua aman</span></div>
    </article>

    <!-- KPI 4: Sisa Hutang (FR-DSH-04) -->
    <article class="kpi-card">
      <div class="kpi-top">
        <span class="kpi-icon kpi-icon--debt" data-icon="receipt" data-size="18"></span>
        <span id="kpiDebtCount" class="kpi-delta text-debt tabular">0 aktif</span>
      </div>
      <div class="min-w-0">
        <p id="kpiDebtValue" class="kpi-value tabular truncate">Rp0</p>
        <p class="kpi-label">Sisa Hutang</p>
      </div>
      <div><span class="pill">Belum lunas</span></div>
    </article>

    <!-- Card 5: Hero Dana Tersedia (FR-DSH-05) -->
    <article class="kpi-hero">
      <div class="hero-body">
        <div>
          <h1 class="hero-title">Dana Tersedia</h1>
          <span class="pill" style="margin-top:6px;">Cash + Rekening</span>
        </div>
        <div>
          <p id="kpiTotalFunds" class="hero-value tabular">Rp0</p>
          <p id="kpiSavingsRatio" class="hero-ratio text-primary tabular">Rasio tabungan —</p>
        </div>
      </div>

      <svg viewBox="0 0 120 120" class="hero-art" aria-hidden="true">
        <rect x="14" y="28" width="84" height="62" rx="14" fill="none" stroke="currentColor" stroke-width="2.5"/>
        <path d="M26 28V20C26 16.686 28.686 14 32 14H82C85.314 14 88 16.686 88 20V28" fill="none" stroke="currentColor" stroke-width="2.5"/>
        <rect x="70" y="48" width="34" height="22" rx="8" fill="var(--color-surface)" stroke="currentColor" stroke-width="2.5"/>
        <circle cx="81" cy="59" r="3.5" fill="var(--color-primary)"/>
        <path d="M28 50H54M28 62H46" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" opacity="0.5"/>
      </svg>
    </article>
  </div>

  <!-- Row 2: Analytics (8 cols) + Watchlist (4 cols) -->
  <div class="analytics-row" style="margin-bottom:var(--space-4);">
    <div class="analytics-combined">
      <!-- Area Chart Panel -->
      <div class="chart-panel">
        <div class="card-header">
          <div>
            <h2 class="section-title">Grafik Arus Kas</h2>
            <p id="chartSubtitle" class="section-subtitle">Perbandingan arus kas 7 hari terakhir</p>
          </div>
          <div class="segmented" role="tablist" aria-label="Rentang grafik">
            <button type="button" data-range="weekly" role="tab" aria-selected="true" class="segmented-btn is-active">Mingguan</button>
            <button type="button" data-range="monthly" role="tab" aria-selected="false" class="segmented-btn">Bulanan</button>
          </div>
        </div>

        <div class="chart-legend">
          <span class="legend-item"><span class="legend-dot legend-dot--income"></span>Pemasukan</span>
          <span class="legend-item"><span class="legend-dot legend-dot--expense"></span>Pengeluaran</span>
        </div>

        <div class="chart-wrap">
          <svg id="cashflowChart" viewBox="0 0 560 220" class="chart-svg" role="img" aria-label="Grafik area pemasukan dan garis putus-putus pengeluaran"></svg>
          <div id="chartTooltip" class="chart-tooltip tabular" role="tooltip"></div>
        </div>

        <!-- Ringkasan tabel aksesibel untuk pembaca layar (AC-CHT-03) -->
        <table id="cashflowTable" class="sr-only">
          <caption>Ringkasan data arus kas</caption>
          <thead>
            <tr><th scope="col">Periode</th><th scope="col">Pemasukan</th><th scope="col">Pengeluaran</th></tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>

      <!-- Stacked Report Panel (FR-CHT-03) -->
      <div class="report-panel">
        <div>
          <h2 class="section-title">Laporan Arus Kas</h2>
          <p id="reportPeriodLabel" class="section-subtitle">Ringkasan periode aktif</p>
        </div>

        <div class="report-stack">
          <div class="report-item">
            <span class="report-icon kpi-icon--primary" data-icon="trending-up" data-size="20"></span>
            <div class="min-w-0">
              <p class="section-subtitle" style="margin:0;">Total Pemasukan</p>
              <p id="reportIncome" class="report-value tabular truncate">Rp0</p>
            </div>
          </div>

          <div class="report-item">
            <span class="report-icon kpi-icon--danger" data-icon="trending-down" data-size="20"></span>
            <div class="min-w-0">
              <p class="section-subtitle" style="margin:0;">Total Pengeluaran</p>
              <p id="reportExpense" class="report-value tabular truncate">Rp0</p>
            </div>
          </div>

          <div class="report-item">
            <span class="report-icon kpi-icon--info" data-icon="piggy-bank" data-size="20"></span>
            <div class="min-w-0">
              <p class="section-subtitle" style="margin:0;">Selisih Bersih</p>
              <p id="reportNet" class="report-value tabular truncate">Rp0</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Pantauan Prioritas: Anggaran & Hutang -->
    <div class="watchlist-card">
      <div class="card-header">
        <div>
          <h2 class="section-title">Pantauan Prioritas</h2>
          <p class="section-subtitle">Anggaran ketat &amp; hutang aktif</p>
        </div>
        <div class="segmented" role="tablist" aria-label="Pilih pantauan">
          <button type="button" data-watch="budget" role="tab" aria-selected="true" class="segmented-btn is-active">Budget</button>
          <button type="button" data-watch="debt" role="tab" aria-selected="false" class="segmented-btn">Hutang</button>
        </div>
      </div>

      <div id="watchlistBody" class="watchlist-body">
        <div class="skeleton-line" style="width:70%;"></div>
        <div class="skeleton-line" style="width:100%;"></div>
        <div class="skeleton-line" style="width:60%;"></div>
      </div>

      <a id="watchlistActionLink" href="<?= e(url('/anggaran')) ?>" class="btn btn-secondary btn-block btn-sm">Kelola semua anggaran</a>
    </div>
  </div>

  <!-- Row 3: 5 Transaksi Terbaru -->
  <section class="card">
    <div class="card-header" style="margin-bottom:var(--space-3);">
      <div>
        <h2 class="section-title">Transaksi Terbaru</h2>
        <p class="section-subtitle">5 catatan pemasukan dan pengeluaran terakhir</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="btn btn-secondary btn-sm" data-open-transfer-modal>
          <span data-icon="repeat" data-size="14"></span>
          <span>Transfer</span>
        </button>
        <a href="<?= e(url('/transaksi')) ?>" class="btn btn-secondary btn-sm">Lihat semua</a>
      </div>
    </div>
    <div id="recentTxList" class="tx-list">
      <div class="skeleton-row"><div class="skeleton-line" style="width:100%;height:36px;"></div></div>
    </div>
  </section>
</section>
