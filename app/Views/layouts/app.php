<?php
declare(strict_types=1);
/** @var string $title */
/** @var string $activeNav */
/** @var string $content */
/** @var array<string, mixed> $bootData */
/** @var string $userName */
/** @var string $userEmail */
/** @var string $userInitials */
/** @var int $overbudgetCount */
?>
<!doctype html>
<html lang="id" class="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#0A0A0B">
  <meta name="description" content="KasKu — Pencatatan keuangan pribadi, kontrol anggaran, dan pantauan hutang.">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($title ?? 'KasKu') ?></title>

  <link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('assets/icons/icon.svg')) ?>">
  <link rel="apple-touch-icon" href="<?= e(asset('assets/icons/icon-192.png')) ?>">

  <script>
    (function () {
      try {
        var saved = localStorage.getItem('kasku_theme');
        if (saved === 'light') {
          document.documentElement.classList.remove('dark');
        } else {
          document.documentElement.classList.add('dark');
        }
        if (localStorage.getItem('kasku_sidebar_collapsed') === '1') {
          document.documentElement.dataset.sidebarCollapsed = '1';
        }
      } catch (e) {}
    })();
  </script>

  <link rel="stylesheet" href="<?= e(asset('assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/components.css')) ?>">
</head>
<body>
  <a href="#mainContent" class="skip-link">Lewati ke konten utama</a>

  <div class="app-shell">
    <?= \App\Core\View::partial('partials/sidebar', [
        'activeNav' => $activeNav,
        'overbudgetCount' => $overbudgetCount,
    ]) ?>

    <div class="workspace">
      <?= \App\Core\View::partial('partials/topbar', [
          'activeNav' => $activeNav,
          'userName' => $userName,
          'userInitials' => $userInitials,
      ]) ?>

      <main id="mainContent" class="main-content" tabindex="-1">
        <?= $content ?>
      </main>
    </div>
  </div>

  <?= \App\Core\View::partial('partials/bottom-nav', [
      'activeNav' => $activeNav,
      'overbudgetCount' => $overbudgetCount,
  ]) ?>

  <?= \App\Core\View::partial('partials/modals', [
      'wallets' => $wallets ?? [],
      'categories' => $categories ?? [],
      'todayDate' => $todayDate ?? today_date(),
  ]) ?>

  <?= \App\Core\View::partial('partials/toast') ?>

  <script id="kasku-boot" type="application/json"><?= json_encode($bootData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
  <script type="module" src="<?= e(asset('assets/js/main.js')) ?>"></script>
</body>
</html>
