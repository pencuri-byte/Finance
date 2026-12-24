<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'FinanceNote - Catatan Keuangan') ?></title>
  <script nonce="<?= e(csp_nonce()) ?>">
    (function () {
      try {
        var saved = localStorage.getItem('financenote_theme');
        var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (saved === 'dark' || (!saved && prefersDark)) {
          document.documentElement.setAttribute('data-theme', 'dark');
        }
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="<?= e(asset_url('frontend/assets/css/style.css')) ?>">
</head>
<body class="<?= !empty($isAuthLayout) ? 'auth-body' : '' ?>">
