          <div class="page-heading">
            <div>
              <p class="eyebrow">PANEL ADMIN</p>
              <h1>Mengatur Akun Admin</h1>
              <p class="muted">Kelola nama tampilan, foto profil, dan password akun Administrator Anda sendiri.</p>
            </div>
            <a class="btn btn-light" href="index.php?page=admin_users">&larr; Kembali ke Kelola Akun</a>
          </div>

          <?php if (!empty($usingDefaultPassword)): ?>
            <div class="alert alert-warning default-pass-alert" role="alert">
              <span>&#9888; Password Administrator masih bawaan awal. Segera ganti dengan kombinasi kuat minimal 10 karakter (huruf besar, kecil, angka, dan simbol).</span>
            </div>
          <?php endif; ?>

          <section class="privacy-banner" role="note">
            <span class="privacy-icon" aria-hidden="true">&#128272;</span>
            <p>
              <strong>Keamanan 2FA Aktif:</strong> Setiap login Administrator wajib memasukkan kode OTP 6 digit yang dikirim ke
              <strong><?= e(mask_email((string)$adminOtpEmail)) ?></strong>.
            </p>
          </section>

          <div class="settings-grid">
            <section id="section-photo" class="panel">
              <h3>Foto profil</h3>
              <div class="photo-card-head">
                <div id="avatarPreviewWrap">
                  <?= render_avatar($accountUser['foto_profil'] ?? null, $accountUser['nama_user'] ?? 'AD', 'avatar-lg') ?>
                </div>
                <div>
                  <strong><?= e($accountUser['nama_user'] ?? '') ?></strong>
                  <p class="muted">@<?= e($accountUser['username'] ?? '') ?> &middot; Administrator</p>
                </div>
              </div>

              <form id="photoForm" method="post" action="index.php?page=admin_settings" enctype="multipart/form-data" class="form-stack" data-validate="profile-photo">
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
                <form method="post" action="index.php?page=admin_settings" class="confirm-form photo-delete-form" data-confirm="Hapus foto profil Administrator saat ini?">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete_photo">
                  <button type="submit" class="btn btn-light">Hapus foto</button>
                </form>
              <?php endif; ?>
            </section>

            <section id="section-name" class="panel">
              <h3>Ganti nama</h3>
              <p class="muted">Nama ini ditampilkan di sidebar dan topbar Panel Admin.</p>
              <form id="nameForm" method="post" action="index.php?page=admin_settings" class="form-stack" data-validate="profile-name">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_name">
                <label for="acc-nama">Nama lengkap</label>
                <input id="acc-nama" name="nama_user" type="text" maxlength="100" value="<?= e($accountUser['nama_user'] ?? '') ?>" required placeholder="Nama lengkap Administrator">
                <p class="form-feedback" role="alert" hidden></p>
                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">Simpan nama</button>
                </div>
              </form>
            </section>

            <section id="section-password" class="panel settings-full">
              <h3>Ubah password sendiri</h3>
              <form id="changePasswordForm" method="post" action="index.php?page=admin_settings" class="form-stack account-form" data-validate="change-password" data-strong-admin="1">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_password">
                <label for="acc-current-password">Password saat ini</label>
                <input id="acc-current-password" name="current_password" type="password" required placeholder="Masukkan password saat ini" autocomplete="current-password">
                <label for="acc-new-password">Password baru</label>
                <input id="acc-new-password" name="new_password" type="password" minlength="10" maxlength="72" required placeholder="Min 10 karakter: huruf besar, kecil, angka, simbol" autocomplete="new-password">
                <label for="acc-confirm-password">Konfirmasi password baru</label>
                <input id="acc-confirm-password" name="password_confirm" type="password" minlength="10" maxlength="72" required placeholder="Ulangi password baru" autocomplete="new-password">
                <p class="form-feedback" role="alert" hidden></p>
                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">Simpan password baru</button>
                </div>
              </form>
            </section>

            <section id="section-security-logs" class="panel settings-full">
              <div class="panel-head">
                <div>
                  <h3>Log Aktivitas Keamanan Terbaru</h3>
                  <p class="muted">10 kejadian keamanan terakhir (tanpa mencatat password, OTP, atau transaksi pengguna).</p>
                </div>
              </div>
              <?php if (empty($securityLogs)): ?>
                <p class="empty-state">Belum ada log aktivitas keamanan tercatat.</p>
              <?php else: ?>
                <div class="table-wrap">
                  <table class="security-log-table">
                    <thead>
                      <tr>
                        <th>WAKTU</th>
                        <th>EVENT</th>
                        <th>AKUN</th>
                        <th>IP</th>
                        <th>DETAIL</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($securityLogs as $log): ?>
                        <tr>
                          <td class="nowrap"><?= e((string)($log['created_at'] ?? '-')) ?></td>
                          <td><span class="event-badge"><?= e((string)($log['event_type'] ?? 'event')) ?></span></td>
                          <td><?= !empty($log['username']) ? '@' . e((string)$log['username']) : '<span class="muted">-</span>' ?></td>
                          <td class="nowrap"><code><?= e((string)($log['ip_address'] ?? '-')) ?></code></td>
                          <td><?= e((string)($log['detail'] ?? '-')) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </section>
          </div>
