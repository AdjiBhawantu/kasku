<?php
declare(strict_types=1);
/** @var int $code */
/** @var string $message */
?>
<section class="auth-card" style="text-align:center;">
  <p class="tabular" style="font-size:2.5rem;font-weight:700;color:var(--color-primary);"><?= (int) $code ?></p>
  <h1 class="section-title"><?= e($code === 404 ? 'Halaman Tidak Ditemukan' : 'Terjadi Kesalahan') ?></h1>
  <p class="section-subtitle" style="font-size:0.875rem;"><?= e($message) ?></p>
  <a href="<?= e(url('/')) ?>" class="btn btn-primary btn-block">Kembali ke Ringkasan</a>
</section>
