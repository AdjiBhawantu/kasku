<?php
declare(strict_types=1);
/** @var string $currentMonth */
?>
<div class="page-header">
  <div>
    <h1 class="page-title">Anggaran &amp; Overbudget</h1>
    <p class="page-subtitle">Urutan otomatis dari pemakaian tertinggi ke terendah</p>
  </div>
  <div class="page-header-actions">
    <input id="budgetMonthInput" type="month" class="input tabular" style="width:auto;" value="<?= e($currentMonth) ?>" aria-label="Pilih bulan anggaran">
  </div>
</div>

<div id="budgetNotice" class="alert alert-primary hidden" role="status"></div>
<div id="budgetGrid" class="budget-grid">
  <div class="card"><div class="state-box">Memuat anggaran...</div></div>
</div>
