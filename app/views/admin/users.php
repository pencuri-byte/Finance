          <div class="page-heading">
            <div>
              <p class="eyebrow">PANEL ADMIN</p>
              <h1>Kelola Akun Pengguna</h1>
              <p class="muted">Aktifkan/nonaktifkan akun, pemulihan email, dan kelola kategori bawaan.</p>
            </div>
          </div>

          <?php if (!empty($usingDefaultPassword)): ?>
            <div class="alert alert-warning default-pass-alert" role="alert">
              <span>&#9888; Akun Administrator masih menggunakan password bawaan.</span>
              <a href="index.php?page=admin_settings#section-password">Ganti password sekarang &rarr;</a>
            </div>
          <?php endif; ?>

          <section class="summary-grid" aria-label="Ringkasan statistik panel admin">
            <article class="summary-card balance-card">
              <span>Total Akun Pengguna</span>
              <h2><?= (int)$stats['total_users'] ?></h2>
              <small>Terdaftar di FinanceNote</small>
            </article>
            <article class="summary-card">
              <span>Akun Aktif</span>
              <h2 class="green"><?= (int)$stats['active_users'] ?></h2>
              <small><?= (int)$stats['inactive_users'] ?> akun dinonaktifkan</small>
            </article>
            <article class="summary-card">
              <span>Kategori Bawaan</span>
              <h2 class="blue-text"><?= (int)$stats['default_categories_count'] ?></h2>
              <small>Otomatis untuk akun baru</small>
            </article>
          </section>

          <div class="admin-grid">
            <div class="admin-main-col">
              <section id="adminEmailPanel" class="panel email-edit-panel"<?= $editEmailUser ? '' : ' hidden' ?>>
                <div class="panel-head">
                  <div>
                    <h3>Pemulihan / Ganti Email Pengguna</h3>
                    <p id="adminEmailTargetLabel" class="muted">
                      <?= $editEmailUser ? 'Akun: ' . e($editEmailUser['nama_user']) . ' (@' . e($editEmailUser['username']) . ')' : 'Pilih pengguna dari tabel untuk memperbarui email pemulihan.' ?>
                    </p>
                  </div>
                </div>
                <form id="adminEmailForm" method="post" action="index.php?page=admin_users" class="email-edit-form" data-validate="admin-email">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="update_email">
                  <input id="admin-email-user-id" type="hidden" name="id_user" value="<?= (int)($editEmailUser['id_user'] ?? 0) ?>">
                  <div class="email-edit-input-wrap">
                    <label for="admin-new-email" class="field-label">Alamat email pemulihan baru</label>
                    <input
                      id="admin-new-email"
                      name="email"
                      type="email"
                      maxlength="120"
                      value="<?= e((string)($editEmailUser['email'] ?? '')) ?>"
                      placeholder="contoh@email.com"
                      required
                    >
                  </div>
                  <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Email</button>
                    <a id="cancelAdminEmailBtn" class="btn btn-light" href="index.php?page=admin_users">Batal</a>
                  </div>
                  <p class="form-feedback full-field" role="alert" hidden></p>
                </form>
              </section>

              <section class="panel">
                <div class="admin-table-head">
                  <h3>Daftar Akun Pengguna</h3>
                  <form method="get" action="index.php" class="admin-filter-form">
                    <input type="hidden" name="page" value="admin_users">
                    <div class="admin-search-wrap">
                      <label for="admin-q" class="sr-only">Cari username atau email</label>
                      <input id="admin-q" name="q" type="search" maxlength="100" value="<?= e($q) ?>" placeholder="Cari username atau email...">
                    </div>
                    <div class="admin-status-wrap">
                      <label for="admin-status" class="sr-only">Filter status akun</label>
                      <select id="admin-status" name="status">
                        <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $statusFilter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        <option value="perlu_email" <?= $statusFilter === 'perlu_email' ? 'selected' : '' ?>>Perlu Email</option>
                      </select>
                    </div>
                    <button type="submit" class="btn btn-light btn-sm">Filter</button>
                    <?php if ($q !== '' || $statusFilter !== 'semua'): ?>
                      <a class="btn btn-light btn-sm" href="index.php?page=admin_users">Reset</a>
                    <?php endif; ?>
                  </form>
                </div>

                <?php if (!$users): ?>
                  <p class="empty-state">Tidak ada akun pengguna yang sesuai dengan filter.</p>
                <?php else: ?>
                  <div class="table-wrap">
                    <table class="admin-table">
                      <thead>
                        <tr>
                          <th>PENGGUNA</th>
                          <th>EMAIL</th>
                          <th>STATUS</th>
                          <th class="text-right">AKSI</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($users as $idx => $u): ?>
                          <?php
                            $isActive = ((int)($u['is_active'] ?? 1) === 1);
                            $emailVal = trim((string)($u['email'] ?? ''));
                            $needsEmail = ($emailVal === '');
                            $toneClass = 'avatar-tone-' . (($idx % 4) + 1);
                          ?>
                          <tr>
                            <td>
                              <div class="user-cell">
                                <?= render_avatar($u['foto_profil'] ?? null, $u['nama_user'] ?? 'U', $toneClass) ?>
                                <div class="user-cell-meta">
                                  <strong><?= e($u['nama_user']) ?></strong>
                                  <small class="muted">@<?= e($u['username']) ?></small>
                                </div>
                              </div>
                            </td>
                            <td>
                              <?php if ($needsEmail): ?>
                                <span class="muted">&mdash; (belum diisi)</span>
                              <?php else: ?>
                                <span><?= e($emailVal) ?></span>
                              <?php endif; ?>
                            </td>
                            <td>
                              <?php if (!$isActive): ?>
                                <span class="pill pill-red">Nonaktif</span>
                              <?php elseif ($needsEmail): ?>
                                <span class="pill pill-warn">Perlu Email</span>
                              <?php else: ?>
                                <span class="pill pill-green">Aktif</span>
                              <?php endif; ?>
                            </td>
                            <td>
                              <div class="admin-row-actions">
                                <a
                                  class="btn btn-sm <?= $needsEmail ? 'btn-primary' : 'btn-outline' ?>"
                                  href="index.php?page=admin_users&amp;edit_email=<?= (int)$u['id_user'] ?>"
                                  data-edit-email
                                  data-user-id="<?= (int)$u['id_user'] ?>"
                                  data-user-name="<?= e($u['nama_user']) ?>"
                                  data-username="<?= e($u['username']) ?>"
                                  data-user-email="<?= e($emailVal) ?>"
                                >Ganti Email</a>

                                <form
                                  method="post"
                                  action="index.php?page=admin_users"
                                  class="confirm-form"
                                  data-confirm="<?= $isActive ? 'Nonaktifkan akun @' . e($u['username']) . '?' : 'Aktifkan kembali akun @' . e($u['username']) . '?' ?>"
                                >
                                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                  <input type="hidden" name="action" value="toggle_status">
                                  <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                                  <input type="hidden" name="next_status" value="<?= $isActive ? '0' : '1' ?>">
                                  <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                    <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                  </button>
                                </form>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </section>

              <section class="panel">
                <div class="panel-head">
                  <div>
                    <h3>Pintasan Mengatur Akun Admin</h3>
                    <p class="muted">Kelola profil administrator Anda sendiri</p>
                  </div>
                </div>
                <div class="admin-shortcuts-grid">
                  <a class="shortcut-card" href="index.php?page=admin_settings#section-name">
                    <span class="shortcut-ico" aria-hidden="true">&#128100;</span>
                    <strong>Ubah Nama Profil</strong>
                  </a>
                  <a class="shortcut-card" href="index.php?page=admin_settings#section-photo">
                    <span class="shortcut-ico" aria-hidden="true">&#128444;</span>
                    <strong>Unggah / Hapus Foto Profil</strong>
                  </a>
                  <a class="shortcut-card" href="index.php?page=admin_settings#section-password">
                    <span class="shortcut-ico" aria-hidden="true">&#128273;</span>
                    <strong>Ubah Password Sendiri</strong>
                  </a>
                </div>
              </section>
            </div>

            <aside class="admin-side-col">
              <section class="panel">
                <div class="panel-head">
                  <div>
                    <h3>Kategori Bawaan</h3>
                    <p class="muted">Diberikan otomatis ke pengguna baru</p>
                  </div>
                  <a href="index.php?page=admin_categories">Kelola semua &rarr;</a>
                </div>

                <?php if (!$defaultCategories): ?>
                  <p class="empty-state">Belum ada kategori bawaan.</p>
                <?php else: ?>
                  <div class="default-cat-chips">
                    <?php foreach ($defaultCategories as $dc): ?>
                      <div class="cat-chip">
                        <span class="cat-chip-name"><?= e($dc['nama_kategori']) ?></span>
                        <a
                          class="cat-chip-btn"
                          href="index.php?page=admin_categories&amp;edit=<?= (int)$dc['id_bawaan'] ?>"
                          title="Edit kategori bawaan <?= e($dc['nama_kategori']) ?>"
                          aria-label="Edit kategori bawaan <?= e($dc['nama_kategori']) ?>"
                        >&#9998;</a>
                        <form
                          method="post"
                          action="index.php?page=admin_users"
                          class="confirm-form"
                          data-confirm="Hapus kategori bawaan <?= e($dc['nama_kategori']) ?>?"
                        >
                          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                          <input type="hidden" name="action" value="delete_default_category">
                          <input type="hidden" name="id_bawaan" value="<?= (int)$dc['id_bawaan'] ?>">
                          <button
                            type="submit"
                            class="cat-chip-btn cat-chip-del"
                            title="Hapus kategori bawaan <?= e($dc['nama_kategori']) ?>"
                            aria-label="Hapus kategori bawaan <?= e($dc['nama_kategori']) ?>"
                          >&#128465;</button>
                        </form>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <button type="button" id="toggleQuickCatBtn" class="btn-dashed-full">+ Tambah Kategori Bawaan</button>

                <form id="quickCatForm" method="post" action="index.php?page=admin_users" class="quick-cat-form" data-validate="default-category" hidden>
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="quick_add_category">
                  <label for="quick-cat-nama" class="field-label">Nama kategori bawaan baru</label>
                  <input id="quick-cat-nama" name="nama_kategori" type="text" maxlength="50" placeholder="Contoh: Investasi, Sedekah" required>
                  <p class="form-feedback" role="alert" hidden></p>
                  <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                    <button type="button" id="cancelQuickCatBtn" class="btn btn-light btn-sm">Batal</button>
                  </div>
                </form>
              </section>
            </aside>
          </div>
