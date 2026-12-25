<?php
$activePage = (string)($page ?? 'dashboard');
$isAdminView = is_admin();
$settingsUrl = $isAdminView ? 'index.php?page=admin_settings' : 'index.php?page=settings';
$brandUrl = $isAdminView ? 'index.php?page=admin_users' : 'index.php?page=dashboard';
$isSettingsActive = in_array($activePage, ['settings', 'account', 'admin_settings'], true);
?>
  <div class="app-shell">
    <aside class="sidebar" id="sidebar">
      <a class="brand" href="<?= e($brandUrl) ?>">
        <span class="brand-mark">F</span>
        <span>FinanceNote</span>
        <?php if ($isAdminView): ?>
          <span class="admin-badge">ADMIN</span>
        <?php endif; ?>
      </a>

      <?php if ($isAdminView): ?>
        <div class="side-label">MENU ADMIN</div>
        <nav class="nav-menu" aria-label="Navigasi panel admin">
          <a class="<?= $activePage === 'admin_users' ? 'active' : '' ?>" href="index.php?page=admin_users">&#128101; <span>Kelola Akun Pengguna</span></a>
          <a class="<?= $activePage === 'admin_categories' ? 'active' : '' ?>" href="index.php?page=admin_categories">&#128193; <span>Kategori Bawaan</span></a>
          <a class="<?= $activePage === 'admin_settings' ? 'active' : '' ?>" href="index.php?page=admin_settings">&#9881; <span>Mengatur Akun</span></a>
        </nav>
      <?php else: ?>
        <div class="side-label">MENU UTAMA</div>
        <nav class="nav-menu" aria-label="Navigasi utama">
          <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard">&#9638; <span>Dashboard</span></a>
          <a class="<?= $activePage === 'transactions' ? 'active' : '' ?>" href="index.php?page=transactions">&#8644; <span>Transaksi</span></a>
          <a class="<?= $activePage === 'categories' ? 'active' : '' ?>" href="index.php?page=categories">&#9636; <span>Kategori</span></a>
          <a class="<?= $activePage === 'budgets' ? 'active' : '' ?>" href="index.php?page=budgets">&#9680; <span>Budget</span></a>
          <a class="<?= $activePage === 'history' ? 'active' : '' ?>" href="index.php?page=history">&#9719; <span>Riwayat</span></a>
          <a class="<?= $isSettingsActive ? 'active' : '' ?>" href="index.php?page=settings">&#9881; <span>Pengaturan</span></a>
          <a class="nav-help-link" href="<?= e(support_gmail_url('Bantuan Pengguna - FinanceNote', support_default_body('umum'))) ?>" target="_blank" rel="noopener noreferrer">&#9993; <span>Bantuan</span></a>
        </nav>
      <?php endif; ?>

      <div class="sidebar-bottom">
        <div class="user-mini">
          <?= render_avatar($_SESSION['foto_profil'] ?? null, $_SESSION['nama_user'] ?? 'U') ?>
          <div class="user-mini-info">
            <strong><?= e($_SESSION['nama_user'] ?? '') ?></strong>
            <small>@<?= e($_SESSION['username'] ?? '') ?></small>
          </div>
          <a class="icon-btn settings-gear<?= $isSettingsActive ? ' active' : '' ?>" href="<?= e($settingsUrl) ?>" aria-label="<?= $isAdminView ? 'Mengatur akun admin' : 'Pengaturan profil' ?>" title="<?= $isAdminView ? 'Mengatur akun admin' : 'Pengaturan profil' ?>">&#9881;</a>
        </div>
        <form method="post" action="index.php?page=logout" class="logout-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="logout-link">&#8618; Keluar</button>
        </form>
      </div>
    </aside>
