          <div class="page-heading">
            <div>
              <p class="eyebrow">KONTROL PENGELUARAN</p>
              <h1>Budget Bulanan</h1>
              <p class="muted">Atur batas pengeluaran bulanan dan dapatkan peringatan otomatis jika hampir habis atau terlampaui.</p>
            </div>
            <form method="get" action="index.php" class="month-picker-form">
              <input type="hidden" name="page" value="budgets">
              <label for="budget-month" class="sr-only">Pilih bulan pantauan budget</label>
              <input id="budget-month" name="bulan" type="month" value="<?= e($selectedMonth) ?>">
              <button type="submit" class="btn btn-light">Tampilkan</button>
            </form>
          </div>

          <?php
            $tot = $overview['total_budget'];
            $tBarClass = $tot['status'] === 'over' ? 'is-over' : ($tot['status'] === 'warning' ? 'is-warn' : 'is-ok');
          ?>

          <?php if ($overview['over_count'] > 0): ?>
            <section class="budget-banner budget-banner-danger" role="alert">
              <div class="budget-banner-head">
                <strong>&#9888; Ada <?= (int)$overview['over_count'] ?> budget yang terlampaui pada <?= e($overview['month_label']) ?></strong>
              </div>
              <ul class="budget-banner-list">
                <?php if ($tot['status'] === 'over'): ?>
                  <li>
                    Target total bulanan terlampaui sebesar <strong><?= rupiah($tot['exceeded']) ?></strong>
                    (terpakai <?= rupiah($tot['spent']) ?> dari <?= rupiah($tot['limit']) ?>).
                  </li>
                <?php endif; ?>
                <?php foreach ($overview['over_categories'] as $oc): ?>
                  <li>
                    Kategori <strong><?= e($oc['nama_kategori']) ?></strong> terlampaui sebesar
                    <strong><?= rupiah($oc['exceeded']) ?></strong>
                    (terpakai <?= rupiah($oc['spent']) ?> dari <?= rupiah($oc['limit']) ?>).
                  </li>
                <?php endforeach; ?>
              </ul>
            </section>
          <?php elseif ($overview['warning_count'] > 0): ?>
            <section class="budget-banner budget-banner-warning" role="status">
              <div class="budget-banner-head">
                <strong>&#9889; Ada <?= (int)$overview['warning_count'] ?> budget yang hampir habis (&ge; 80%)</strong>
              </div>
              <ul class="budget-banner-list">
                <?php if ($tot['status'] === 'warning'): ?>
                  <li>
                    Target total bulanan sudah terpakai <strong><?= number_format($tot['percent'], 0, ',', '.') ?>%</strong>
                    (sisa <?= rupiah($tot['remaining']) ?>).
                  </li>
                <?php endif; ?>
                <?php foreach ($overview['warning_categories'] as $wc): ?>
                  <li>
                    Kategori <strong><?= e($wc['nama_kategori']) ?></strong> sudah terpakai
                    <strong><?= number_format($wc['percent'], 0, ',', '.') ?>%</strong>
                    (sisa <?= rupiah($wc['remaining']) ?>).
                  </li>
                <?php endforeach; ?>
              </ul>
            </section>
          <?php elseif ($overview['has_any_budget']): ?>
            <section class="budget-banner budget-banner-ok" role="status">
              <strong>&#10004; Semua budget bulan <?= e($overview['month_label']) ?> masih aman di bawah 80%.</strong>
            </section>
          <?php endif; ?>

          <div class="budget-top-grid">
            <section class="panel">
              <h3>Target total pengeluaran bulanan</h3>
              <p class="muted">Berlaku otomatis sebagai batas total pengeluaran setiap bulan.</p>
              <form id="budgetTotalForm" method="post" action="index.php?page=budgets&amp;bulan=<?= e($selectedMonth) ?>" class="form-stack" data-validate="budget-total">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_total">
                <input type="hidden" name="bulan" value="<?= e($selectedMonth) ?>">
                <label for="total-budget-input">Batas total bulanan (Rp)</label>
                <input id="total-budget-input" name="batas_budget" type="number" min="0" step="1000" value="<?= e($tot['limit'] !== null ? (string)$tot['limit'] : '') ?>" placeholder="Contoh: 3000000 (0 / kosong untuk hapus)">
                <p class="form-feedback" role="alert" hidden></p>
                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">Simpan target total</button>
                </div>
              </form>
            </section>

            <section class="panel">
              <div class="panel-head">
                <div>
                  <h3>Ringkasan <?= e($overview['month_label']) ?></h3>
                  <p class="muted">Perbandingan pengeluaran terhadap target</p>
                </div>
                <span class="pill <?= $tot['status'] === 'over' ? 'pill-red' : ($tot['status'] === 'warning' ? 'pill-warn' : ($tot['has_limit'] ? 'pill-green' : 'pill-neutral')) ?>">
                  <?= e($tot['label']) ?>
                </span>
              </div>

              <div class="budget-summary-stats">
                <div>
                  <span class="muted">Pengeluaran bulan ini</span>
                  <strong class="red"><?= rupiah($tot['spent']) ?></strong>
                </div>
                <div>
                  <span class="muted">Target total bulanan</span>
                  <strong><?= $tot['has_limit'] ? rupiah($tot['limit']) : 'Belum diatur' ?></strong>
                </div>
                <div>
                  <span class="muted">Total alokasi kategori</span>
                  <strong><?= rupiah($overview['sum_category_budgets']) ?></strong>
                </div>
              </div>

              <?php if ($tot['has_limit']): ?>
                <div class="progress-track progress-lg">
                  <div class="progress-fill <?= $tBarClass ?>" style="width: <?= number_format($tot['bar_percent'], 1, '.', '') ?>%"></div>
                </div>
                <div class="comp-row-meta">
                  <strong><?= e(format_percent((float)$tot['percent'], 1)) ?> terpakai</strong>
                  <?php if ($tot['status'] === 'over'): ?>
                    <strong class="red">Melebihi <?= rupiah($tot['exceeded']) ?></strong>
                  <?php else: ?>
                    <span class="green">Sisa <?= rupiah($tot['remaining']) ?></span>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <p class="muted">Masukkan angka di samping untuk mengaktifkan peringatan total budget bulanan.</p>
              <?php endif; ?>
            </section>
          </div>

          <section class="panel">
            <div class="panel-head">
              <div>
                <h3>Budget bulanan per kategori</h3>
                <p class="muted">Kosongkan atau isi 0 untuk menghapus batas pada kategori tertentu.</p>
              </div>
            </div>

            <?php if (!$overview['categories']): ?>
              <p class="empty-state">Belum ada kategori. <a href="index.php?page=categories">Tambah kategori dulu</a>.</p>
            <?php else: ?>
              <form id="budgetCategoriesForm" method="post" action="index.php?page=budgets&amp;bulan=<?= e($selectedMonth) ?>" data-validate="budget-categories">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_categories">
                <input type="hidden" name="bulan" value="<?= e($selectedMonth) ?>">

                <div class="budget-grid">
                  <?php foreach ($overview['categories'] as $cat): ?>
                    <?php
                      $catBar = $cat['status'] === 'over' ? 'is-over' : ($cat['status'] === 'warning' ? 'is-warn' : 'is-ok');
                      $pillClass = $cat['status'] === 'over'
                          ? 'pill-red'
                          : ($cat['status'] === 'warning'
                              ? 'pill-warn'
                              : ($cat['has_limit'] ? 'pill-green' : 'pill-neutral'));
                    ?>
                    <article class="budget-cat-card<?= $cat['status'] === 'over' ? ' card-over' : ($cat['status'] === 'warning' ? ' card-warn' : '') ?>">
                      <div class="comp-row-top">
                        <div>
                          <strong><?= e($cat['nama_kategori']) ?></strong>
                          <small class="muted block-sub">Terpakai: <?= rupiah($cat['spent']) ?></small>
                        </div>
                        <span class="pill <?= $pillClass ?>"><?= e($cat['label']) ?></span>
                      </div>

                      <?php if ($cat['has_limit']): ?>
                        <div class="progress-track">
                          <div class="progress-fill <?= $catBar ?>" style="width: <?= number_format($cat['bar_percent'], 1, '.', '') ?>%"></div>
                        </div>
                        <div class="comp-row-meta">
                          <span><?= e(format_percent((float)$cat['percent'], 0)) ?> dari <?= rupiah($cat['limit']) ?></span>
                          <?php if ($cat['status'] === 'over'): ?>
                            <strong class="red">Lebih <?= rupiah($cat['exceeded']) ?></strong>
                          <?php else: ?>
                            <span class="muted">Sisa <?= rupiah($cat['remaining']) ?></span>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>

                      <div class="budget-input-group">
                        <label for="budget-cat-<?= (int)$cat['id_kategori'] ?>" class="field-label">Batas <?= e($cat['nama_kategori']) ?> (Rp)</label>
                        <input
                          id="budget-cat-<?= (int)$cat['id_kategori'] ?>"
                          name="budget_kategori[<?= (int)$cat['id_kategori'] ?>]"
                          type="number"
                          min="0"
                          step="1000"
                          value="<?= e($cat['batas_anggaran'] !== null ? (string)$cat['batas_anggaran'] : '') ?>"
                          placeholder="Tanpa batas"
                        >
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>

                <p class="form-feedback" role="alert" hidden></p>
                <div class="form-actions budget-save-bar">
                  <button type="submit" class="btn btn-primary">Simpan semua budget kategori</button>
                </div>
              </form>
            <?php endif; ?>
          </section>
