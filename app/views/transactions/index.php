          <div class="page-heading">
            <div>
              <p class="eyebrow">KELOLA CATATAN</p>
              <h1>Transaksi</h1>
              <p class="muted">Tambah, ubah, cari, filter, dan export catatan pemasukan atau pengeluaran.</p>
            </div>
          </div>

          <?php
            $txBudget = $currentBudget ?? ['total_budget' => ['status' => 'none', 'limit' => null, 'spent' => 0, 'exceeded' => 0], 'over_categories' => [], 'month' => date('Y-m'), 'month_label' => format_month_id(date('Y-m'))];
            $txTotalBudget = $txBudget['total_budget'];
            $txOverCats = $txBudget['over_categories'] ?? [];
          ?>
          <?php if ($txTotalBudget['status'] === 'over' || count($txOverCats) > 0): ?>
            <section class="budget-banner budget-banner-danger" role="alert">
              <div class="budget-banner-head">
                <strong>&#9888; Budget bulan <?= e($txBudget['month_label']) ?> sedang terlampaui</strong>
                <a class="btn btn-light btn-sm" href="index.php?page=budgets">Cek Budget</a>
              </div>
              <p class="budget-banner-note">
                <?php if ($txTotalBudget['status'] === 'over'): ?>
                  Total pengeluaran melebihi budget sebesar <strong><?= rupiah($txTotalBudget['exceeded']) ?></strong>.
                <?php endif; ?>
                <?php if ($txOverCats): ?>
                  Kategori over budget:
                  <strong><?= e(implode(', ', array_column($txOverCats, 'nama_kategori'))) ?></strong>.
                <?php endif; ?>
              </p>
            </section>
          <?php endif; ?>

          <section class="panel">
            <h3><?= $edit ? 'Ubah transaksi' : 'Tambah transaksi' ?></h3>
            <?php if (!$categories): ?>
              <p class="alert">Kategori masih kosong. Tambahkan di menu <a href="index.php?page=categories">Kategori</a> atau pilih opsi tambah di dropdown.</p>
            <?php endif; ?>
            <form
              id="transactionForm"
              method="post"
              action="index.php?page=transactions"
              class="transaction-form"
              data-validate="transaction"
              data-current-month="<?= e($txBudget['month']) ?>"
              data-total-budget="<?= e($txTotalBudget['limit'] !== null ? (string)$txTotalBudget['limit'] : '') ?>"
              data-total-spent="<?= e((string)$txTotalBudget['spent']) ?>"
              data-edit-category="<?= $edit ? (int)$edit['id_kategori'] : 0 ?>"
              data-edit-type="<?= $edit ? e((string)$edit['jenis']) : '' ?>"
              data-edit-amount="<?= $edit ? e((string)$edit['nominal']) : '0' ?>"
              data-edit-month="<?= $edit ? e(substr((string)$edit['tanggal'], 0, 7)) : '' ?>"
            >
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
                <select id="tx-kategori" name="id_kategori" required data-add-url="index.php?page=categories&amp;focus=1">
                  <option value="">Pilih kategori</option>
                  <?php foreach ($categories as $c): ?>
                    <option
                      value="<?= (int)$c['id_kategori'] ?>"
                      data-budget="<?= e($c['batas_anggaran'] !== null ? (string)$c['batas_anggaran'] : '') ?>"
                      data-spent="<?= e((string)($c['pengeluaran_bulan_ini'] ?? 0)) ?>"
                      <?= (int)($edit['id_kategori'] ?? 0) === (int)$c['id_kategori'] ? 'selected' : '' ?>
                    >
                      <?= e($c['nama_kategori']) ?>
                    </option>
                  <?php endforeach; ?>
                  <option value="__add_new__">+ Tambah kategori baru...</option>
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

              <div id="txBudgetHint" class="budget-live-hint full-field" role="status" hidden></div>
              <p class="form-feedback full-field" role="alert" hidden></p>

              <div class="full-field form-actions">
                <button type="submit" class="btn btn-primary"><?= $edit ? 'Simpan perubahan' : 'Simpan transaksi' ?></button>
                <?php if ($edit): ?>
                  <a class="btn btn-light" href="index.php?page=transactions">Batal</a>
                <?php endif; ?>
              </div>
            </form>
          </section>

          <section class="panel">
            <div class="panel-head">
              <div>
                <h3>Daftar transaksi</h3>
                <p class="muted"><?= e($periodLabel) ?></p>
              </div>
              <div class="panel-head-actions">
                <span class="muted"><?= count($transactions) ?> catatan</span>
                <?php
                  $exportQuery = http_build_query([
                      'page' => 'transactions',
                      'export' => 'csv',
                      'periode' => $periode,
                      'q' => $q,
                      'jenis_filter' => $jenisFilter,
                      'kategori_filter' => $kategoriFilter > 0 ? $kategoriFilter : '',
                      'tanggal_acuan' => $tanggalAcuan,
                      'bulan_acuan' => $bulanAcuan,
                  ]);
                ?>
                <a class="btn btn-light btn-sm" href="index.php?<?= e($exportQuery) ?>">&#11015; Export CSV</a>
              </div>
            </div>

            <div class="period-tabs" role="navigation" aria-label="Filter periode transaksi">
              <?php
                $periodOptions = [
                    'semua' => 'Semua',
                    'harian' => 'Harian',
                    'mingguan' => 'Mingguan',
                    'bulanan' => 'Bulanan',
                ];
                foreach ($periodOptions as $pKey => $pLabel):
                    $tabQuery = http_build_query([
                        'page' => 'transactions',
                        'periode' => $pKey,
                        'q' => $q,
                        'jenis_filter' => $jenisFilter,
                        'kategori_filter' => $kategoriFilter > 0 ? $kategoriFilter : '',
                        'tanggal_acuan' => $tanggalAcuan,
                        'bulan_acuan' => $bulanAcuan,
                    ]);
              ?>
                <a class="period-tab<?= $periode === $pKey ? ' active' : '' ?>" href="index.php?<?= e($tabQuery) ?>"><?= e($pLabel) ?></a>
              <?php endforeach; ?>
            </div>

            <form id="txFilterForm" method="get" action="index.php" class="filter-bar">
              <input type="hidden" name="page" value="transactions">
              <input type="hidden" name="periode" value="<?= e($periode) ?>">

              <div class="filter-field filter-search">
                <label for="filter-q" class="field-label">Cari transaksi</label>
                <input id="filter-q" name="q" type="search" maxlength="100" value="<?= e($q) ?>" placeholder="Cari keterangan atau kategori...">
              </div>

              <div class="filter-field">
                <label for="filter-jenis" class="field-label">Jenis</label>
                <select id="filter-jenis" name="jenis_filter">
                  <option value="semua" <?= $jenisFilter === 'semua' ? 'selected' : '' ?>>Semua jenis</option>
                  <option value="pemasukan" <?= $jenisFilter === 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
                  <option value="pengeluaran" <?= $jenisFilter === 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
                </select>
              </div>

              <div class="filter-field">
                <label for="filter-kategori" class="field-label">Kategori</label>
                <select id="filter-kategori" name="kategori_filter">
                  <option value="">Semua kategori</option>
                  <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id_kategori'] ?>" <?= $kategoriFilter === (int)$c['id_kategori'] ? 'selected' : '' ?>>
                      <?= e($c['nama_kategori']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <?php if (in_array($periode, ['harian', 'mingguan'], true)): ?>
                <div class="filter-field">
                  <label for="filter-date" class="field-label"><?= $periode === 'harian' ? 'Tanggal' : 'Akhir minggu' ?></label>
                  <input id="filter-date" name="tanggal_acuan" type="date" value="<?= e($tanggalAcuan) ?>">
                </div>
              <?php elseif ($periode === 'bulanan'): ?>
                <div class="filter-field">
                  <label for="filter-month" class="field-label">Bulan</label>
                  <input id="filter-month" name="bulan_acuan" type="month" value="<?= e($bulanAcuan) ?>">
                </div>
              <?php endif; ?>

              <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Terapkan</button>
                <?php if ($hasActiveFilter): ?>
                  <a class="btn btn-light" href="index.php?page=transactions">Reset</a>
                <?php endif; ?>
              </div>
            </form>

            <div class="filter-summary">
              <span>Pemasukan: <strong class="green"><?= rupiah($filteredSummary['pemasukan']) ?></strong></span>
              <span>Pengeluaran: <strong class="red"><?= rupiah($filteredSummary['pengeluaran']) ?></strong></span>
              <span>Selisih: <strong class="<?= $filteredSummary['selisih'] >= 0 ? 'green' : 'red' ?>"><?= rupiah($filteredSummary['selisih']) ?></strong></span>
            </div>

            <?php if (!$transactions): ?>
              <p class="empty-state"><?= $hasActiveFilter ? 'Tidak ada transaksi yang cocok dengan pencarian atau filter.' : 'Belum ada transaksi.' ?></p>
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
                        <td class="<?= $t['jenis'] === 'pemasukan' ? 'green' : 'red' ?>">
                          <?= $t['jenis'] === 'pemasukan' ? '+' : '-' ?><?= rupiah($t['nominal']) ?>
                        </td>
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
