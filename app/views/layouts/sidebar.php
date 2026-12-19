<?php
$activePage = (string)($page ?? 'dashboard');
$isSettingsActive = in_array($activePage, ['settings', 'account'], true);
?>
  <div class="app-shell">
    <aside class="sidebar" id="sidebar">
      <a class="brand" href="index.php?page=dashboard"><span class="brand-mark">F</span> FinanceNote</a>
      <div class="side-label">MENU UTAMA</div>
      <nav class="nav-menu" aria-label="Navigasi utama">
        <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard">&#9638; <span>Dashboard</span></a>
        <a class="<?= $activePage === 'transactions' ? 'active' : '' ?>" href="index.php?page=transactions">&#8644; <span>Transaksi</span></a>
        <a class="<?= $activePage === 'categories' ? 'active' : '' ?>" href="index.php?page=categories">&#9636; <span>Kategori</span></a>
        <a class="<?= $activePage === 'budgets' ? 'active' : '' ?>" href="index.php?page=budgets">&#9680; <span>Budget</span></a>
        <a class="<?= $activePage === 'history' ? 'active' : '' ?>" href="index.php?page=history">&#9719; <span>Riwayat</span></a>
        <a class="<?= $isSettingsActive ? 'active' : '' ?>" href="index.php?page=settings">&#9881; <span>Pengaturan</span></a>
      </nav>
      <div class="sidebar-bottom">
        <div class="user-mini">
          <?= render_avatar($_SESSION['foto_profil'] ?? null, $_SESSION['nama_user'] ?? 'U') ?>
          <div class="user-mini-info">
            <strong><?= e($_SESSION['nama_user'] ?? '') ?></strong>
            <small>@<?= e($_SESSION['username'] ?? '') ?></small>
          </div>
          <a class="icon-btn settings-gear<?= $isSettingsActive ? ' active' : '' ?>" href="index.php?page=settings" aria-label="Pengaturan profil" title="Pengaturan profil">&#9881;</a>
        </div>
        <a class="logout-link" href="index.php?page=logout">&#8618; Keluar</a>
      </div>
    </aside>
