<?php
declare(strict_types=1);
/** @var string $activeNav */
/** @var int $overbudgetCount */
?>
<aside id="desktopSidebar" class="sidebar" aria-label="Sidebar navigasi">
  <a href="<?= e(url('/')) ?>" class="sidebar-brand">
    <span class="brand-mark" data-icon="wallet" data-size="20"></span>
    <span class="sidebar-label min-w-0">
      <span class="brand-title truncate" style="display:block;">KasKu</span>
      <span class="brand-subtitle truncate" style="display:block;">Keuangan Pribadi</span>
    </span>
  </a>

  <nav class="sidebar-nav" aria-label="Menu utama">
    <div>
      <p class="nav-section-title sidebar-label">Menu Utama</p>
      <ul class="nav-list">
        <li>
          <a href="<?= e(url('/')) ?>" class="nav-link<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>"<?= $activeNav === 'dashboard' ? ' aria-current="page"' : '' ?>>
            <span class="nav-icon" data-icon="layout-dashboard" data-size="18"></span>
            <span class="sidebar-label truncate">Ringkasan</span>
          </a>
        </li>
        <li>
          <a href="<?= e(url('/transaksi')) ?>" class="nav-link<?= $activeNav === 'transaksi' ? ' is-active' : '' ?>"<?= $activeNav === 'transaksi' ? ' aria-current="page"' : '' ?>>
            <span class="nav-icon" data-icon="arrow-left-right" data-size="18"></span>
            <span class="sidebar-label truncate">Transaksi</span>
          </a>
        </li>
        <li>
          <a href="<?= e(url('/anggaran')) ?>" class="nav-link<?= $activeNav === 'anggaran' ? ' is-active' : '' ?>"<?= $activeNav === 'anggaran' ? ' aria-current="page"' : '' ?>>
            <span class="nav-icon" data-icon="alert-triangle" data-size="18"></span>
            <span class="sidebar-label truncate">Anggaran</span>
            <span id="sidebarOverbudgetBadge" class="nav-badge sidebar-label tabular<?= $overbudgetCount > 0 ? '' : ' hidden' ?>"><?= (int) $overbudgetCount ?></span>
          </a>
        </li>
        <li>
          <a href="<?= e(url('/hutang')) ?>" class="nav-link<?= $activeNav === 'hutang' ? ' is-active' : '' ?>"<?= $activeNav === 'hutang' ? ' aria-current="page"' : '' ?>>
            <span class="nav-icon" data-icon="receipt" data-size="18"></span>
            <span class="sidebar-label truncate">Hutang</span>
          </a>
        </li>
        <li>
          <a href="<?= e(url('/pengaturan')) ?>" class="nav-link<?= $activeNav === 'pengaturan' ? ' is-active' : '' ?>"<?= $activeNav === 'pengaturan' ? ' aria-current="page"' : '' ?>>
            <span class="nav-icon" data-icon="settings" data-size="18"></span>
            <span class="sidebar-label truncate">Pengaturan</span>
          </a>
        </li>
      </ul>
    </div>

    <div>
      <p class="nav-section-title sidebar-label">Tindakan Cepat</p>
      <div class="sidebar-actions">
        <button type="button" class="btn btn-primary btn-block sidebar-action-btn" data-open-tx-modal>
          <span data-icon="plus" data-size="16"></span>
          <span class="sidebar-label truncate">Catat transaksi</span>
        </button>
        <button type="button" class="btn btn-secondary btn-block sidebar-action-btn" data-open-debt-modal>
          <span data-icon="file-plus" data-size="16"></span>
          <span class="sidebar-label truncate">Catat hutang</span>
        </button>
      </div>
    </div>
  </nav>

  <div class="sidebar-footer">
    <form method="post" action="<?= e(url('/logout')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="sidebar-footer-btn">
        <span data-icon="log-out" data-size="16"></span>
        <span class="sidebar-label truncate">Keluar</span>
      </button>
    </form>
  </div>
</aside>
