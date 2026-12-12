<?php
require_once __DIR__ . '/backend/helpers.php';

$page = $_GET['page'] ?? (isset($_SESSION['user_id']) ? 'dashboard' : 'login');
$validPages = ['login', 'register', 'otp', 'forgot_password', 'reset_password', 'logout', 'dashboard', 'transactions', 'categories', 'history', 'account'];
$publicPages = ['login', 'register', 'otp', 'forgot_password', 'reset_password'];

if (!in_array($page, $validPages, true)) {
    $_SESSION['flash'] = 'Halaman tidak ditemukan.';
    redirect(isset($_SESSION['user_id']) ? 'index.php?page=dashboard' : 'index.php?page=login');
}

if (!in_array($page, $publicPages, true) && $page !== 'logout') {
    require_login();
}
if (in_array($page, $publicPages, true) && isset($_SESSION['user_id'])) {
    redirect('index.php?page=dashboard');
}

if (in_array($page, ['login', 'register', 'otp', 'forgot_password', 'reset_password', 'logout'], true)) {
    require __DIR__ . '/backend/controllers/auth.php';
} elseif ($page === 'dashboard') {
    require __DIR__ . '/backend/controllers/dashboard.php';
} elseif ($page === 'transactions') {
    require __DIR__ . '/backend/controllers/transactions.php';
} elseif ($page === 'categories') {
    require __DIR__ . '/backend/controllers/categories.php';
} elseif ($page === 'history') {
    require __DIR__ . '/backend/controllers/history.php';
} elseif ($page === 'account') {
    require __DIR__ . '/backend/controllers/account.php';
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FinanceNote - Catatan Keuangan</title>
  <link rel="stylesheet" href="frontend/assets/css/style.css">
</head>
<body class="<?= in_array($page, $publicPages, true) ? 'auth-body' : '' ?>">
<?php if (in_array($page, $publicPages, true)): ?>
  <main class="auth-wrap">
    <section class="auth-intro">
      <div class="brand brand-light"><span class="brand-mark">F</span> FinanceNote</div>
      <div>
        <p class="eyebrow">ATUR UANG, ATUR MASA DEPAN</p>
        <h1>Keuangan lebih rapi, hidup lebih tenang.</h1>
        <p>Catat pemasukan dan pengeluaranmu dalam satu tempat yang sederhana.</p>
      </div>
      <footer class="auth-foot">FinanceNote &middot; Catatan keuangan pribadi</footer>
    </section>

    <section class="auth-panel">
      <div class="auth-card">
        <div class="brand"><span class="brand-mark">F</span> FinanceNote</div>
        <?php
          if ($page === 'login') {
              $authHeading = 'Selamat datang kembali!';
              $authSub = 'Masuk untuk melihat catatan keuanganmu.';
          } elseif ($page === 'register') {
              $authHeading = 'Buat akun baru';
              $authSub = 'Daftar untuk mulai mengelola keuangan.';
          } elseif ($page === 'forgot_password') {
              $authHeading = 'Lupa password';
              $authSub = 'Masukkan email atau username akunmu untuk menerima kode OTP reset password.';
          } elseif ($page === 'reset_password') {
              $authHeading = 'Buat password baru';
              $authSub = 'Masukkan password baru untuk akun ' . e((string)($resetSession['username'] ?? '')) . '.';
          } else {
              $isResetOtp = (($pending['purpose'] ?? '') === 'reset_password');
              $authHeading = $isResetOtp ? 'Verifikasi OTP reset password' : 'Verifikasi kode OTP';
              $authSub = 'Masukkan 6 digit kode OTP yang dikirim ke ' . mask_email((string)($pending['email'] ?? '')) . '.';
          }
        ?>
        <h2><?= e($authHeading) ?></h2>
        <p class="muted"><?= e($authSub) ?></p>
        <?php if ($flash): ?><div class="alert"><?= e($flash) ?></div><?php endif; ?>

        <?php if ($page === 'login'): ?>
          <form id="loginForm" method="post" action="index.php?page=login" class="form-stack" data-validate="login">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="login-username">Username atau Email</label>
            <input id="login-username" name="username" type="text" maxlength="120" placeholder="Masukkan username atau email" required autocomplete="username">
            <div class="label-row">
              <label for="login-password">Password</label>
              <a class="forgot-link" href="index.php?page=forgot_password">Lupa password?</a>
            </div>
            <input id="login-password" name="password" type="password" placeholder="Masukkan password" required autocomplete="current-password">
            <p class="form-feedback" role="alert" hidden></p>
            <button type="submit" class="btn btn-primary btn-full">Masuk</button>
          </form>
          <p class="auth-switch">Belum punya akun? <a href="index.php?page=register">Daftar sekarang</a></p>
        <?php elseif ($page === 'register'): ?>
          <form id="registerForm" method="post" action="index.php?page=register" class="form-stack" data-validate="register">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="reg-nama">Nama lengkap</label>
            <input id="reg-nama" name="nama_user" type="text" maxlength="100" required placeholder="Nama kamu">
            <label for="reg-username">Username</label>
            <input id="reg-username" name="username" type="text" maxlength="50" required placeholder="Buat username">
            <label for="reg-email">Email</label>
            <input id="reg-email" name="email" type="email" maxlength="120" required placeholder="nama@email.com" autocomplete="email">
            <label for="reg-password">Password</label>
            <input id="reg-password" name="password" type="password" minlength="8" required placeholder="Minimal 8 karakter">
            <p class="form-feedback" role="alert" hidden></p>
            <button type="submit" class="btn btn-primary btn-full">Buat akun</button>
          </form>
          <p class="auth-switch">Sudah punya akun? <a href="index.php?page=login">Login</a></p>
        <?php elseif ($page === 'forgot_password'): ?>
          <form id="forgotForm" method="post" action="index.php?page=forgot_password" class="form-stack" data-validate="forgot">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="forgot-identifier">Email atau Username</label>
            <input id="forgot-identifier" name="identifier" type="text" maxlength="120" required placeholder="Masukkan email atau username" autocomplete="username">
            <p class="form-feedback" role="alert" hidden></p>
            <button type="submit" class="btn btn-primary btn-full">Kirim kode OTP</button>
          </form>
          <p class="auth-switch">Ingat password? <a href="index.php?page=login">Kembali ke Login</a></p>
        <?php elseif ($page === 'reset_password'): ?>
          <form id="resetForm" method="post" action="index.php?page=reset_password" class="form-stack" data-validate="reset">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="reset-password">Password baru</label>
            <input id="reset-password" name="password" type="password" minlength="8" required placeholder="Minimal 8 karakter" autocomplete="new-password">
            <label for="reset-confirm">Konfirmasi password baru</label>
            <input id="reset-confirm" name="password_confirm" type="password" minlength="8" required placeholder="Ulangi password baru" autocomplete="new-password">
            <p class="form-feedback" role="alert" hidden></p>
            <button type="submit" class="btn btn-primary btn-full">Simpan password baru</button>
          </form>
          <div class="otp-meta">
            <form method="post" action="index.php?page=reset_password" class="otp-inline-action">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="cancel_reset">
              <button type="submit" class="btn-link muted">Batal dan kembali ke Login</button>
            </form>
          </div>
        <?php else: ?>
          <form id="otpForm" method="post" action="index.php?page=otp" class="form-stack" data-validate="otp">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="verify">
            <label for="otp-code">Kode OTP (6 digit)</label>
            <input id="otp-code" class="otp-input" name="otp_code" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="000000" required autocomplete="one-time-code">
            <p class="form-feedback" role="alert" hidden></p>
            <button type="submit" class="btn btn-primary btn-full">
              <?= (($pending['purpose'] ?? '') === 'reset_password') ? 'Verifikasi kode OTP' : 'Verifikasi &amp; Masuk' ?>
            </button>
          </form>
          <div class="otp-meta">
            <form method="post" action="index.php?page=otp" class="otp-inline-action">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="resend">
              <button type="submit" class="btn-link">Kirim ulang OTP</button>
            </form>
            <form method="post" action="index.php?page=otp" class="otp-inline-action">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="cancel">
              <button type="submit" class="btn-link muted">Batal</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
<?php else: ?>
  <div class="app-shell">
    <aside class="sidebar" id="sidebar">
      <a class="brand" href="index.php?page=dashboard"><span class="brand-mark">F</span> FinanceNote</a>
      <div class="side-label">MENU UTAMA</div>
      <nav class="nav-menu" aria-label="Navigasi utama">
        <a class="<?= $page === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard">&#9638; <span>Dashboard</span></a>
        <a class="<?= $page === 'transactions' ? 'active' : '' ?>" href="index.php?page=transactions">&#8644; <span>Transaksi</span></a>
        <a class="<?= $page === 'categories' ? 'active' : '' ?>" href="index.php?page=categories">&#9636; <span>Kategori</span></a>
        <a class="<?= $page === 'history' ? 'active' : '' ?>" href="index.php?page=history">&#9719; <span>Riwayat</span></a>
        <a class="<?= $page === 'account' ? 'active' : '' ?>" href="index.php?page=account">&#9881; <span>Ubah Password</span></a>
      </nav>
      <div class="sidebar-bottom">
        <div class="user-mini">
          <div class="avatar"><?= e(strtoupper(substr($_SESSION['nama_user'] ?? 'U', 0, 1))) ?></div>
          <div>
            <strong><?= e($_SESSION['nama_user'] ?? '') ?></strong>
            <small>@<?= e($_SESSION['username'] ?? '') ?></small>
          </div>
        </div>
        <a class="logout-link" href="index.php?page=logout">&#8618; Keluar</a>
      </div>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka menu navigasi">&#9776;</button>
        <div>
          <span class="muted">Catatan Keuangan Pribadi</span>
          <strong><?= e($_SESSION['nama_user'] ?? '') ?></strong>
        </div>
      </header>

      <div class="content">
        <?php if ($flash): ?><div class="alert"><?= e($flash) ?></div><?php endif; ?>

        <?php if ($page === 'dashboard'): ?>
          <div class="page-heading">
            <div>
              <p class="eyebrow">RINGKASAN</p>
              <h1>Dashboard</h1>
              <p class="muted">Pantau kondisi keuanganmu hari ini.</p>
            </div>
            <a class="btn btn-primary" href="index.php?page=transactions">+ Tambah transaksi</a>
          </div>

          <section class="summary-grid">
            <article class="summary-card balance-card">
              <span>Total saldo</span>
              <h2><?= rupiah($balance) ?></h2>
              <small>Saldo dari seluruh transaksi</small>
            </article>
            <article class="summary-card">
              <span>Total pemasukan</span>
              <h2 class="green"><?= rupiah($totals['pemasukan']) ?></h2>
              <small>Uang yang diterima</small>
            </article>
            <article class="summary-card">
              <span>Total pengeluaran</span>
              <h2 class="red"><?= rupiah($totals['pengeluaran']) ?></h2>
              <small>Uang yang dikeluarkan</small>
            </article>
          </section>

          <section class="panel chart-panel">
            <div class="panel-head">
              <div>
                <h3>Ringkasan 6 bulan</h3>
                <p class="muted">Perbandingan pemasukan dan pengeluaran</p>
              </div>
            </div>
            <div class="chart" id="financeChart" data-api="api/chart.php">
              <div class="chart-empty">Memuat grafik...</div>
            </div>
            <div class="chart-legend">
              <span><i class="dot green-bg"></i> Pemasukan</span>
              <span><i class="dot red-bg"></i> Pengeluaran</span>
            </div>
          </section>

          <section class="panel">
            <div class="panel-head">
              <div>
                <h3>Transaksi terbaru</h3>
                <p class="muted">Enam catatan terakhir</p>
              </div>
              <a href="index.php?page=transactions">Lihat semua &rarr;</a>
            </div>
            <?php if (!$recent): ?>
              <p class="empty-state">Belum ada transaksi. Tambahkan transaksi pertamamu.</p>
            <?php else: ?>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Tanggal</th>
                      <th>Keterangan</th>
                      <th>Kategori</th>
                      <th>Jenis</th>
                      <th>Nominal</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($recent as $row): ?>
                      <tr>
                        <td><?= e($row['tanggal']) ?></td>
                        <td><?= e($row['keterangan'] ?: '-') ?></td>
                        <td><?= e($row['nama_kategori']) ?></td>
                        <td>
                          <span class="pill <?= $row['jenis'] === 'pemasukan' ? 'pill-green' : 'pill-red' ?>">
                            <?= e(ucfirst($row['jenis'])) ?>
                          </span>
                        </td>
                        <td class="<?= $row['jenis'] === 'pemasukan' ? 'green' : 'red' ?>">
                          <?= $row['jenis'] === 'pemasukan' ? '+' : '-' ?><?= rupiah($row['nominal']) ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>

        <?php elseif ($page === 'transactions'): ?>
          <div class="page-heading">
            <div>
              <p class="eyebrow">KELOLA CATATAN</p>
              <h1>Transaksi</h1>
              <p class="muted">Tambah, ubah, dan hapus pemasukan atau pengeluaran.</p>
            </div>
          </div>

          <section class="panel">
            <h3><?= $edit ? 'Ubah transaksi' : 'Tambah transaksi' ?></h3>
            <?php if (!$categories): ?>
              <p class="alert">Buat kategori terlebih dahulu di menu Kategori.</p>
            <?php endif; ?>
            <form id="transactionForm" method="post" action="index.php?page=transactions" class="transaction-form" data-validate="transaction">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="id_transaksi" value="<?= (int)($edit['id_transaksi'] ?? 0) ?>">

              <div>
                <label for="tx-jenis">Jenis transaksi</label>
                <select id="tx-jenis" name="jenis" required>
                  <option value="pemasukan" <?= ($edit['jenis'] ?? '') === 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
                  <option value="pengeluaran" <?= ($edit['jenis'] ?? '') === 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
                </select>
              </div>

              <div>
                <label for="tx-kategori">Kategori</label>
                <select id="tx-kategori" name="id_kategori" required>
                  <option value="">Pilih kategori</option>
                  <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id_kategori'] ?>" <?= (int)($edit['id_kategori'] ?? 0) === (int)$c['id_kategori'] ? 'selected' : '' ?>>
                      <?= e($c['nama_kategori']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div>
                <label for="tx-nominal">Nominal (Rp)</label>
                <input id="tx-nominal" type="number" name="nominal" min="1" step="0.01" value="<?= e((string)($edit['nominal'] ?? '')) ?>" required>
              </div>

              <div>
                <label for="tx-tanggal">Tanggal</label>
                <input id="tx-tanggal" type="date" name="tanggal" value="<?= e($edit['tanggal'] ?? date('Y-m-d')) ?>" required>
              </div>

              <div class="full-field">
                <label for="tx-keterangan">Keterangan</label>
                <input id="tx-keterangan" type="text" name="keterangan" maxlength="200" value="<?= e($edit['keterangan'] ?? '') ?>" placeholder="Contoh: Gaji bulanan, makan siang">
              </div>

              <p class="form-feedback full-field" role="alert" hidden></p>

              <div class="full-field form-actions">
                <button type="submit" class="btn btn-primary" <?= !$categories ? 'disabled' : '' ?>>
                  <?= $edit ? 'Simpan perubahan' : 'Simpan transaksi' ?>
                </button>
                <?php if ($edit): ?>
                  <a class="btn btn-light" href="index.php?page=transactions">Batal</a>
                <?php endif; ?>
              </div>
            </form>
          </section>

          <section class="panel">
            <div class="panel-head">
              <h3>Daftar transaksi</h3>
              <span class="muted"><?= count($transactions) ?> catatan</span>
            </div>
            <?php if (!$transactions): ?>
              <p class="empty-state">Belum ada transaksi.</p>
            <?php else: ?>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Tanggal</th>
                      <th>Keterangan</th>
                      <th>Kategori</th>
                      <th>Jenis</th>
                      <th>Nominal</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($transactions as $t): ?>
                      <tr>
                        <td><?= e($t['tanggal']) ?></td>
                        <td><?= e($t['keterangan'] ?: '-') ?></td>
                        <td><?= e($t['nama_kategori']) ?></td>
                        <td><?= e(ucfirst($t['jenis'])) ?></td>
                        <td><?= rupiah($t['nominal']) ?></td>
                        <td class="actions">
                          <a href="index.php?page=transactions&amp;edit=<?= (int)$t['id_transaksi'] ?>">Edit</a>
                          <form method="post" action="index.php?page=transactions" class="confirm-form" data-confirm="Hapus transaksi ini?">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id_transaksi" value="<?= (int)$t['id_transaksi'] ?>">
                            <button type="submit" class="text-danger">Hapus</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>

        <?php elseif ($page === 'categories'): ?>
          <div class="page-heading">
            <div>
              <p class="eyebrow">PENGATURAN DATA</p>
              <h1>Kategori</h1>
              <p class="muted">Kelompokkan transaksi agar lebih mudah dibaca.</p>
            </div>
          </div>

          <section class="panel">
            <h3><?= $editCategory ? 'Ubah kategori' : 'Tambah kategori' ?></h3>
            <form id="categoryForm" method="post" action="index.php?page=categories" class="inline-form" data-validate="category">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="id_kategori" value="<?= (int)($editCategory['id_kategori'] ?? 0) ?>">
              <div class="cat-field">
                <label for="cat-nama" class="field-label">Nama kategori</label>
                <input id="cat-nama" type="text" name="nama_kategori" maxlength="50" value="<?= e($editCategory['nama_kategori'] ?? '') ?>" placeholder="Contoh: Makan, Gaji, Transportasi" required>
              </div>
              <div class="cat-actions">
                <button type="submit" class="btn btn-primary"><?= $editCategory ? 'Simpan perubahan' : 'Tambah' ?></button>
                <?php if ($editCategory): ?>
                  <a class="btn btn-light" href="index.php?page=categories">Batal</a>
                <?php endif; ?>
              </div>
              <p class="form-feedback" role="alert" hidden></p>
            </form>
          </section>

          <section class="panel">
            <h3>Daftar kategori</h3>
            <?php if (!$categories): ?>
              <p class="empty-state">Belum ada kategori.</p>
            <?php else: ?>
              <div class="category-grid">
                <?php foreach ($categories as $c): ?>
                  <div class="category-item">
                    <div>
                      <strong><?= e($c['nama_kategori']) ?></strong>
                      <small><?= (int)$c['jumlah_transaksi'] ?> transaksi</small>
                    </div>
                    <div class="actions">
                      <a href="index.php?page=categories&amp;edit=<?= (int)$c['id_kategori'] ?>">Edit</a>
                      <?php if ((int)$c['jumlah_transaksi'] === 0): ?>
                        <form method="post" action="index.php?page=categories" class="confirm-form" data-confirm="Hapus kategori?">
                          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id_kategori" value="<?= (int)$c['id_kategori'] ?>">
                          <button type="submit" class="text-danger">Hapus</button>
                        </form>
                      <?php else: ?>
                        <small class="muted">Digunakan</small>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>

        <?php elseif ($page === 'history'): ?>
          <div class="page-heading">
            <div>
              <p class="eyebrow">AKTIVITAS AKUN</p>
              <h1>Riwayat</h1>
              <p class="muted">Catatan aktivitas transaksi dan kategori.</p>
            </div>
          </div>

          <section class="panel">
            <?php if (!$history): ?>
              <p class="empty-state">Belum ada aktivitas.</p>
            <?php else: ?>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Waktu</th>
                      <th>Aktivitas</th>
                      <th>Detail</th>
                      <th>Kategori</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($history as $h): ?>
                      <tr>
                        <td><?= e($h['tanggal']) ?></td>
                        <td><?= e(ucfirst(str_replace('_', ' ', $h['aksi']))) ?></td>
                        <td><?= e($h['detail']) ?></td>
                        <td><?= e($h['nama_kategori'] ?? '-') ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>

        <?php elseif ($page === 'account'): ?>
          <div class="page-heading">
            <div>
              <p class="eyebrow">KEAMANAN AKUN</p>
              <h1>Ubah Password</h1>
              <p class="muted">Perbarui password akun <?= e($accountUser['nama_user'] ?? '') ?> (@<?= e($accountUser['username'] ?? '') ?>).</p>
            </div>
          </div>

          <section class="panel">
            <h3>Reset password akun</h3>
            <p class="muted">Email terdaftar: <strong><?= e($accountUser['email'] ?: '-') ?></strong></p>
            <form id="changePasswordForm" method="post" action="index.php?page=account" class="form-stack account-form" data-validate="change-password">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <label for="acc-current-password">Password saat ini</label>
              <input id="acc-current-password" name="current_password" type="password" required placeholder="Masukkan password saat ini" autocomplete="current-password">
              <label for="acc-new-password">Password baru</label>
              <input id="acc-new-password" name="new_password" type="password" minlength="8" required placeholder="Minimal 8 karakter" autocomplete="new-password">
              <label for="acc-confirm-password">Konfirmasi password baru</label>
              <input id="acc-confirm-password" name="password_confirm" type="password" minlength="8" required placeholder="Ulangi password baru" autocomplete="new-password">
              <p class="form-feedback" role="alert" hidden></p>
              <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan password baru</button>
              </div>
            </form>
          </section>
        <?php endif; ?>
      </div>

      <footer class="app-footer">
        <p>&copy; <?= date('Y') ?> FinanceNote &middot; Catatan Keuangan Pribadi</p>
      </footer>
    </main>
  </div>
<?php endif; ?>
<script src="frontend/assets/js/app.js"></script>
</body>
</html>
