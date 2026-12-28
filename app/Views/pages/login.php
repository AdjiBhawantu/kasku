<?php
declare(strict_types=1);
/** @var string|null $error */
/** @var string $oldEmail */
?>
<section class="auth-card" aria-labelledby="loginTitle">
  <div class="auth-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <span class="brand-mark" aria-hidden="true">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
      </span>
      <div>
        <p class="brand-title">KasKu</p>
        <p class="brand-subtitle">Keuangan Pribadi</p>
      </div>
    </div>
    <button type="button" class="btn-icon" data-theme-toggle-static aria-label="Ganti tema terang atau gelap">
      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
    </button>
  </div>

  <div class="auth-header">
    <h1 id="loginTitle" class="page-title">Masuk ke KasKu</h1>
    <p class="section-subtitle">Gunakan akun pemilik untuk mengakses catatan keuangan Anda.</p>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/login')) ?>" class="form-stack">
    <?= csrf_field() ?>

    <div class="field">
      <label for="loginEmail" class="field-label">Email</label>
      <input id="loginEmail" name="email" type="email" autocomplete="email" class="input" value="<?= e($oldEmail) ?>" placeholder="nama@email.com" required autofocus>
    </div>

    <div class="field">
      <label for="loginPassword" class="field-label">Password</label>
      <input id="loginPassword" name="password" type="password" autocomplete="current-password" class="input" placeholder="Masukkan password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Masuk</button>
  </form>

  <p class="section-subtitle" style="text-align:center;">Akses pribadi · Tidak ada registrasi publik.</p>
</section>
