<?php declare(strict_types=1); ?>
<div class="page-header">
  <div>
    <h1 class="page-title">Catatan Hutang</h1>
    <p class="page-subtitle">Pantau sisa hutang, jatuh tempo, dan riwayat cicilan</p>
  </div>
  <div class="page-header-actions">
    <button type="button" class="btn btn-primary" data-open-debt-modal>
      <span data-icon="plus" data-size="16"></span>
      <span>Catat hutang</span>
    </button>
  </div>
</div>

<div class="kpi-grid" style="grid-template-columns:repeat(2,minmax(0,1fr));max-width:520px;">
  <article class="kpi-card">
    <p class="kpi-label">Total Sisa Hutang Aktif</p>
    <p id="debtSummaryTotal" class="kpi-value tabular text-debt">Rp0</p>
  </article>
  <article class="kpi-card">
    <p class="kpi-label">Jumlah Hutang Aktif</p>
    <p id="debtSummaryCount" class="kpi-value tabular">0 hutang</p>
  </article>
</div>

<div id="debtGrid" class="debt-grid">
  <div class="card"><div class="state-box">Memuat catatan hutang...</div></div>
</div>
