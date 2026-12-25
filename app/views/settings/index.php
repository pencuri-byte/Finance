          <div class="page-heading">
            <div>
              <p class="eyebrow">PENGATURAN AKUN</p>
              <h1>Pengaturan Profil &amp; Keamanan</h1>
              <p class="muted">Kelola foto profil, nama tampilan, dan password akunmu.</p>
            </div>
          </div>

          <div class="settings-grid">
            <section class="panel">
              <h3>Foto profil</h3>
              <div class="photo-card-head">
                <div id="avatarPreviewWrap">
                  <?= render_avatar($accountUser['foto_profil'] ?? null, $accountUser['nama_user'] ?? 'U', 'avatar-lg') ?>
                </div>
                <div>
                  <strong><?= e($accountUser['nama_user'] ?? '') ?></strong>
                  <p class="muted">@<?= e($accountUser['username'] ?? '') ?> &middot; <?= e($accountUser['email'] ?: '-') ?></p>
                </div>
              </div>

              <form id="photoForm" method="post" action="index.php?page=settings" enctype="multipart/form-data" class="form-stack" data-validate="profile-photo">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_photo">
                <label for="acc-photo">Pilih foto baru (JPG, PNG, WebP, maks 2 MB)</label>
                <input id="acc-photo" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" required>
                <p class="form-feedback" role="alert" hidden></p>
                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">Simpan foto</button>
                </div>
              </form>

              <?php if (!empty($accountUser['foto_profil'])): ?>
                <form method="post" action="index.php?page=settings" class="confirm-form photo-delete-form" data-confirm="Hapus foto profil saat ini?">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete_photo">
                  <button type="submit" class="btn btn-light">Hapus foto</button>
                </form>
              <?php endif; ?>
            </section>

            <section class="panel">
              <h3>Ganti nama</h3>
              <p class="muted">Nama ini ditampilkan di dashboard dan profil aplikasi.</p>
              <form id="nameForm" method="post" action="index.php?page=settings" class="form-stack" data-validate="profile-name">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_name">
                <label for="acc-nama">Nama lengkap</label>
                <input id="acc-nama" name="nama_user" type="text" maxlength="100" value="<?= e($accountUser['nama_user'] ?? '') ?>" required placeholder="Nama lengkap">
                <p class="form-feedback" role="alert" hidden></p>
                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">Simpan nama</button>
                </div>
              </form>
            </section>

            <section class="panel settings-full">
              <h3>Ubah password</h3>
              <form id="changePasswordForm" method="post" action="index.php?page=settings" class="form-stack account-form" data-validate="change-password">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_password">
                <label for="acc-current-password">Password saat ini</label>
                <input id="acc-current-password" name="current_password" type="password" required placeholder="Masukkan password saat ini" autocomplete="current-password">
                <label for="acc-new-password">Password baru</label>
                <input id="acc-new-password" name="new_password" type="password" minlength="8" maxlength="72" required placeholder="Min 8 karakter: huruf besar, kecil, angka" autocomplete="new-password">
                <label for="acc-confirm-password">Konfirmasi password baru</label>
                <input id="acc-confirm-password" name="password_confirm" type="password" minlength="8" maxlength="72" required placeholder="Ulangi password baru" autocomplete="new-password">
                <p class="form-feedback" role="alert" hidden></p>
                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">Simpan password baru</button>
                </div>
              </form>
            </section>

            <section class="panel settings-full help-panel">
              <h3>Pusat Bantuan</h3>
              <p class="muted">
                Butuh bantuan terkait akun, lupa email pemulihan, atau kendala lainnya? Hubungi Administrator melalui email
                <strong><?= e(support_email()) ?></strong>.
              </p>
              <div class="help-panel-actions">
                <a class="btn btn-primary" href="<?= e(support_gmail_url('Bantuan Pengguna - FinanceNote', support_default_body('umum'))) ?>" target="_blank" rel="noopener noreferrer">&#9993; Hubungi via Gmail</a>
                <a class="btn btn-light" href="<?= e(support_mailto_url('Bantuan Pengguna - FinanceNote', support_default_body('umum'))) ?>">Buka Aplikasi Email</a>
              </div>
            </section>
          </div>
