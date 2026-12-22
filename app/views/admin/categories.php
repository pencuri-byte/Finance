          <div class="page-heading">
            <div>
              <p class="eyebrow">PANEL ADMIN</p>
              <h1>Kategori Bawaan</h1>
              <p class="muted">Daftar kategori standar yang otomatis diberikan saat pengguna baru mendaftar.</p>
            </div>
            <a class="btn btn-light" href="index.php?page=admin_users">&larr; Kembali ke Kelola Akun</a>
          </div>

          <section class="panel">
            <h3><?= $editCategory ? 'Ubah Kategori Bawaan' : 'Tambah Kategori Bawaan' ?></h3>
            <form id="defaultCategoryForm" method="post" action="index.php?page=admin_categories" class="inline-form" data-validate="default-category">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="id_bawaan" value="<?= (int)($editCategory['id_bawaan'] ?? 0) ?>">
              <div class="cat-field">
                <label for="def-cat-nama" class="field-label">Nama kategori bawaan</label>
                <input
                  id="def-cat-nama"
                  name="nama_kategori"
                  type="text"
                  maxlength="50"
                  value="<?= e($editCategory['nama_kategori'] ?? '') ?>"
                  placeholder="Contoh: Investasi, Donasi, Langganan"
                  required
                >
              </div>
              <div class="cat-actions">
                <button type="submit" class="btn btn-primary"><?= $editCategory ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
                <?php if ($editCategory): ?>
                  <a class="btn btn-light" href="index.php?page=admin_categories">Batal</a>
                <?php endif; ?>
              </div>
              <p class="form-feedback full-field" role="alert" hidden></p>
            </form>
          </section>

          <section class="panel">
            <div class="panel-head">
              <div>
                <h3>Daftar Kategori Bawaan</h3>
                <p class="muted"><?= count($defaultCategories) ?> kategori aktif untuk akun pengguna baru</p>
              </div>
            </div>

            <?php if (!$defaultCategories): ?>
              <p class="empty-state">Belum ada kategori bawaan.</p>
            <?php else: ?>
              <div class="category-grid">
                <?php foreach ($defaultCategories as $dc): ?>
                  <div class="category-item">
                    <div>
                      <strong><?= e($dc['nama_kategori']) ?></strong>
                      <small>Diberikan otomatis ke akun baru</small>
                    </div>
                    <div class="actions">
                      <a href="index.php?page=admin_categories&amp;edit=<?= (int)$dc['id_bawaan'] ?>">Edit</a>
                      <form
                        method="post"
                        action="index.php?page=admin_categories"
                        class="confirm-form"
                        data-confirm="Hapus kategori bawaan <?= e($dc['nama_kategori']) ?>?"
                      >
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_bawaan" value="<?= (int)$dc['id_bawaan'] ?>">
                        <button type="submit" class="text-danger">Hapus</button>
                      </form>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>
