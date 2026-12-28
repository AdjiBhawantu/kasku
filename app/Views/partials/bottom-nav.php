<?php
declare(strict_types=1);
/** @var string $activeNav */
/** @var int $overbudgetCount */
?>
<nav class="bottom-nav" aria-label="Navigasi bawah mobile">
  <div class="bottom-nav-inner">
    <a href="<?= e(url('/')) ?>" class="bottom-nav-item<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>"<?= $activeNav === 'dashboard' ? ' aria-current="page"' : '' ?>>
      <span data-icon="layout-dashboard" data-size="20"></span>
      <span>Ringkasan</span>
    </a>
    <a href="<?= e(url('/transaksi')) ?>" class="bottom-nav-item<?= $activeNav === 'transaksi' ? ' is-active' : '' ?>"<?= $activeNav === 'transaksi' ? ' aria-current="page"' : '' ?>>
      <span data-icon="arrow-left-right" data-size="20"></span>
      <span>Transaksi</span>
    </a>
    <div class="bottom-nav-add-slot">
      <button type="button" class="bottom-nav-fab" data-open-tx-modal aria-label="Catat transaksi baru">
        <span data-icon="plus" data-size="24"></span>
      </button>
    </div>
    <a href="<?= e(url('/anggaran')) ?>" class="bottom-nav-item<?= $activeNav === 'anggaran' ? ' is-active' : '' ?>"<?= $activeNav === 'anggaran' ? ' aria-current="page"' : '' ?>>
      <span data-icon="alert-triangle" data-size="20"></span>
      <span>Anggaran</span>
      <span id="mobileOverbudgetBadge" class="bottom-nav-badge tabular<?= $overbudgetCount > 0 ? '' : ' hidden' ?>"><?= (int) $overbudgetCount ?></span>
    </a>
    <a href="<?= e(url('/hutang')) ?>" class="bottom-nav-item<?= $activeNav === 'hutang' ? ' is-active' : '' ?>"<?= $activeNav === 'hutang' ? ' aria-current="page"' : '' ?>>
      <span data-icon="receipt" data-size="20"></span>
      <span>Hutang</span>
    </a>
  </div>
</nav>
