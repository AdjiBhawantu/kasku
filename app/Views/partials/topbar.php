<?php
declare(strict_types=1);
/** @var string $activeNav */
/** @var string $userName */
/** @var string $userInitials */
?>
<header class="topbar-wrap">
  <div class="topbar">
    <div class="topbar-left">
      <button type="button" id="sidebarToggleBtn" class="btn-icon btn-icon--bordered desktop-only" aria-label="Tutup atau buka sidebar" aria-expanded="true">
        <span data-icon="panel-left" data-size="18"></span>
      </button>

      <a href="<?= e(url('/')) ?>" class="mobile-brand">
        <span class="brand-mark brand-mark--sm" data-icon="wallet" data-size="16"></span>
        <span class="mobile-brand-name">KasKu</span>
      </a>

      <label class="search-box">
        <span class="sr-only">Cari transaksi atau hutang</span>
        <span class="search-box-icon" data-icon="search" data-size="16"></span>
        <input id="globalSearch" type="search" class="search-input" placeholder="Cari transaksi atau hutang..." autocomplete="off">
        <kbd class="search-kbd">⌘K</kbd>
      </label>
    </div>

    <div class="topbar-right">
      <button type="button" class="btn btn-primary btn-sm desktop-only" data-open-tx-modal>
        <span data-icon="plus" data-size="16"></span>
        <span>Catat</span>
      </button>

      <button type="button" id="themeToggleBtn" class="btn-icon" aria-label="Ganti tema terang atau gelap" title="Ganti tema">
        <span id="themeIcon" data-icon="sun" data-size="18"></span>
      </button>

      <a href="<?= e(url('/pengaturan')) ?>" class="btn-icon mobile-tablet-only" aria-label="Pengaturan" title="Pengaturan">
        <span data-icon="settings" data-size="18"></span>
      </a>

      <a href="<?= e(url('/pengaturan')) ?>" class="avatar-badge" title="<?= e($userName) ?>" aria-label="Profil <?= e($userName) ?>">
        <?= e($userInitials) ?>
        <span class="avatar-dot" aria-hidden="true"></span>
      </a>
    </div>
  </div>
</header>
