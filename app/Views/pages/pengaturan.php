<?php
declare(strict_types=1);
/** @var list<array<string, mixed>> $wallets */
/** @var string $currentMonth */
/** @var string $userName */
/** @var string $userEmail */
?>
<div class="page-header">
  <div>
    <h1 class="page-title">Pengaturan</h1>
    <p class="page-subtitle">Saldo awal dompet, tema, keamanan akun, kategori, dan ekspor CSV</p>
  </div>
</div>

<div class="settings-grid">
  <!-- Saldo Awal Dompet (FR-SET-01) -->
  <section class="card form-stack">
    <div>
      <h2 class="section-title">Saldo Awal Dompet</h2>
      <p class="section-subtitle">Saldo saat ini dihitung otomatis dari saldo awal ditambah seluruh transaksi dan transfer.</p>
    </div>
    <div id="walletSettingsList" class="form-stack">
      <div class="state-box">Memuat dompet...</div>
    </div>
  </section>

  <!-- Ganti Password & Tema (FR-SET-02) -->
  <section class="card form-stack">
    <div>
      <h2 class="section-title">Akun &amp; Tampilan</h2>
      <p class="section-subtitle"><?= e($userName) ?> · <?= e($userEmail) ?></p>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px;border-radius:10px;background:var(--color-elevated);border:1px solid var(--color-border);">
      <div>
        <p style="font-weight:600;font-size:0.875rem;">Tema Antarmuka</p>
        <p class="section-subtitle">Mode gelap nyaman untuk malam hari</p>
      </div>
      <button type="button" id="settingsThemeBtn" class="btn btn-secondary btn-sm">Ganti Tema</button>
    </div>

    <form id="passwordForm" class="form-stack" novalidate>
      <div class="field">
        <label for="currentPassword" class="field-label">Password Saat Ini</label>
        <input id="currentPassword" name="current_password" type="password" class="input" autocomplete="current-password" required>
        <p class="field-error" data-error-for="current_password"></p>
      </div>
      <div class="field">
        <label for="newPassword" class="field-label">Password Baru (min. 8 karakter)</label>
        <input id="newPassword" name="new_password" type="password" class="input" autocomplete="new-password" required>
        <p class="field-error" data-error-for="new_password"></p>
      </div>
      <div class="field">
        <label for="confirmPassword" class="field-label">Konfirmasi Password Baru</label>
        <input id="confirmPassword" name="confirm_password" type="password" class="input" autocomplete="new-password" required>
        <p class="field-error" data-error-for="confirm_password"></p>
      </div>
      <button type="submit" id="passwordSubmitBtn" class="btn btn-primary">Perbarui Password</button>
    </form>

    <form method="post" action="<?= e(url('/logout')) ?>" style="padding-top:var(--space-2);border-top:1px solid var(--color-border);">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-danger btn-block">
        <span data-icon="log-out" data-size="16"></span>
        <span>Keluar dari KasKu</span>
      </button>
    </form>
  </section>

  <!-- Ekspor CSV (FR-EXP-01) -->
  <section class="card form-stack">
    <div>
      <h2 class="section-title">Ekspor Data ke CSV</h2>
      <p class="section-subtitle">Unduh laporan transaksi bulanan (UTF-8, aman dari formula injection).</p>
    </div>
    <form method="get" action="<?= e(url('/export/transaksi')) ?>" class="form-stack">
      <div class="field">
        <label for="exportMonth" class="field-label">Pilih Bulan</label>
        <input id="exportMonth" name="month" type="month" class="input tabular" value="<?= e($currentMonth) ?>" required>
      </div>
      <button type="submit" class="btn btn-secondary">
        <span data-icon="download" data-size="16"></span>
        <span>Unduh CSV</span>
      </button>
    </form>
  </section>

  <!-- Kelola Kategori (FR-CAT-02) -->
  <section class="card form-stack">
    <div>
      <h2 class="section-title">Kategori Transaksi</h2>
      <p class="section-subtitle">Tambah kategori baru sesuai kebutuhan pencatatan Anda.</p>
    </div>
    <form id="addCategoryForm" class="form-stack" novalidate>
      <div class="form-row-2">
        <div class="field">
          <label for="catName" class="field-label">Nama Kategori</label>
          <input id="catName" name="name" type="text" maxlength="60" class="input" placeholder="Contoh: Kesehatan" required>
          <p class="field-error" data-error-for="name"></p>
        </div>
        <div class="field">
          <label for="catType" class="field-label">Jenis</label>
          <select id="catType" name="type" class="select">
            <option value="expense">Pengeluaran</option>
            <option value="income">Pemasukan</option>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-sm" style="align-self:flex-start;">Tambah Kategori</button>
    </form>
    <div id="categorySettingsList" class="category-list"></div>
  </section>
</div>
