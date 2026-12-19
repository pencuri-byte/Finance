          <div class="page-heading">
            <div>
              <p class="eyebrow">PENGATURAN DATA</p>
              <h1>Kategori</h1>
              <p class="muted">Kelompokkan transaksi dan atur batas budget bulanan per kategori.</p>
            </div>
            <a class="btn btn-light" href="index.php?page=budgets">Kelola semua budget</a>
          </div>

          <section class="panel">
            <h3><?= $editCategory ? 'Ubah kategori' : 'Tambah kategori' ?></h3>
            <form id="categoryForm" method="post" action="index.php?page=categories" class="category-form" data-validate="category">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="id_kategori" value="<?= (int)($editCategory['id_kategori'] ?? 0) ?>">
              <div class="cat-field">
                <label for="cat-nama" class="field-label">Nama kategori</label>
                <input id="cat-nama" type="text" name="nama_kategori" maxlength="50" value="<?= e($editCategory['nama_kategori'] ?? '') ?>" placeholder="Contoh: Makan, Gaji, Transportasi" required>
              </div>
              <div class="cat-budget-field">
                <label for="cat-budget" class="field-label">Budget bulanan (Rp, opsional)</label>
                <input id="cat-budget" type="number" name="batas_anggaran" min="0" step="1000" value="<?= e(($editCategory['batas_anggaran'] ?? null) !== null ? (string)$editCategory['batas_anggaran'] : '') ?>" placeholder="Kosongkan jika tanpa batas">
              </div>
              <div class="cat-actions">
                <button type="submit" class="btn btn-primary"><?= $editCategory ? 'Simpan perubahan' : 'Tambah' ?></button>
                <?php if ($editCategory): ?>
                  <a class="btn btn-light" href="index.php?page=categories">Batal</a>
                <?php endif; ?>
              </div>
              <p class="form-feedback full-field" role="alert" hidden></p>
            </form>
          </section>

          <section class="panel">
            <h3>Daftar kategori</h3>
            <?php if (!$categories): ?>
              <p class="empty-state">Belum ada kategori.</p>
            <?php else: ?>
              <div class="category-grid">
                <?php foreach ($categories as $c): ?>
                  <?php
                    $cLimit = $c['batas_anggaran'] !== null ? (float)$c['batas_anggaran'] : null;
                    $cSpent = (float)($c['pengeluaran_bulan_ini'] ?? 0);
                    $cEval = BudgetModel::evaluateLimit($cSpent, $cLimit);
                    $cBarClass = $cEval['status'] === 'over' ? 'is-over' : ($cEval['status'] === 'warning' ? 'is-warn' : 'is-ok');
                  ?>
                  <div class="category-item category-item-rich">
                    <div class="category-item-main">
                      <div class="category-item-top">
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
                      <?php if ($cEval['has_limit']): ?>
                        <div class="category-budget-box">
                          <div class="progress-track">
                            <div class="progress-fill <?= $cBarClass ?>" style="width: <?= number_format($cEval['bar_percent'], 1, '.', '') ?>%"></div>
                          </div>
                          <div class="comp-row-meta">
                            <span class="muted">Bulan ini: <?= rupiah($cEval['spent']) ?> / <?= rupiah($cEval['limit']) ?></span>
                            <span class="pill <?= $cEval['status'] === 'over' ? 'pill-red' : ($cEval['status'] === 'warning' ? 'pill-warn' : 'pill-green') ?>">
                              <?= e($cEval['label']) ?>
                            </span>
                          </div>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>
