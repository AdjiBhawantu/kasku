<?php
declare(strict_types=1);
/** @var string $title */
/** @var string $content */
?>
<!doctype html>
<html lang="id" class="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#0A0A0B">
  <title><?= e($title ?? 'KasKu') ?></title>
  <link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('assets/icons/icon.svg')) ?>">
  <script>
    (function () {
      try {
        if (localStorage.getItem('kasku_theme') === 'light') {
          document.documentElement.classList.remove('dark');
        }
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="<?= e(asset('assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/components.css')) ?>">
</head>
<body class="auth-page">
  <?= $content ?>
  <script>
    document.querySelectorAll('[data-theme-toggle-static]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var isDark = document.documentElement.classList.toggle('dark');
        try { localStorage.setItem('kasku_theme', isDark ? 'dark' : 'light'); } catch (e) {}
      });
    });
  </script>
</body>
</html>
