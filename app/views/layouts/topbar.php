<?php
$activePage = (string)($page ?? 'dashboard');
$isAdminView = is_admin();
$settingsUrl = $isAdminView ? 'index.php?page=admin_settings' : 'index.php?page=settings';
$isSettingsActive = in_array($activePage, ['settings', 'account', 'admin_settings'], true);
$navBudgetAlert = $budgetAlert ?? ['over_count' => 0, 'warning_count' => 0];
$navOverCount = (int)($navBudgetAlert['over_count'] ?? 0);
$navWarnCount = (int)($navBudgetAlert['warning_count'] ?? 0);
?>
    <main class="main-area">
      <header class="topbar">
        <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka menu navigasi">&#9776;</button>
        <div class="topbar-actions">
          <?php if (!$isAdminView): ?>
            <?php if ($navOverCount > 0): ?>
              <a class="budget-pill budget-pill-danger" href="index.php?page=budgets" title="Lihat detail budget yang terlampaui">
                &#9888; <?= $navOverCount ?> Over Budget
              </a>
            <?php elseif ($navWarnCount > 0): ?>
              <a class="budget-pill budget-pill-warn" href="index.php?page=budgets" title="Lihat detail budget yang hampir habis">
                &#9889; <?= $navWarnCount ?> Hampir Habis
              </a>
            <?php endif; ?>
          <?php endif; ?>
          <button type="button" class="theme-toggle" data-theme-toggle aria-label="Ganti mode gelap atau terang">Mode Gelap</button>
          <div class="topbar-profile">
            <?= render_avatar($_SESSION['foto_profil'] ?? null, $_SESSION['nama_user'] ?? 'U', 'avatar-sm') ?>
            <div class="topbar-user">
              <span class="muted"><?= $isAdminView ? 'Administrator' : 'Catatan Keuangan Pribadi' ?></span>
              <strong><?= e($_SESSION['nama_user'] ?? '') ?></strong>
            </div>
            <a class="icon-btn settings-gear<?= $isSettingsActive ? ' active' : '' ?>" href="<?= e($settingsUrl) ?>" aria-label="<?= $isAdminView ? 'Mengatur akun admin' : 'Pengaturan akun' ?>" title="<?= $isAdminView ? 'Mengatur akun admin' : 'Pengaturan akun' ?>">&#9881;</a>
          </div>
        </div>
      </header>

      <div class="content">
        <?php if (!empty($flash)): ?>
          <?php $alertClass = match ($flashType ?? 'info') {
              'danger' => 'alert alert-danger',
              'warning' => 'alert alert-warning',
              'success' => 'alert alert-success',
              default => 'alert',
          }; ?>
          <div class="<?= e($alertClass) ?>" role="alert"><?= e($flash) ?></div>
        <?php endif; ?>
