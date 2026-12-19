          <div class="page-heading">
            <div>
              <p class="eyebrow">RINGKASAN &amp; ANALISIS</p>
              <h1>Dashboard</h1>
              <p class="muted">Pantau saldo, budget, dan perbandingan antar kategori bulan <?= e($selectedMonthLabel) ?>.</p>
            </div>
            <div class="heading-actions">
              <form method="get" action="index.php" class="month-picker-form">
                <input type="hidden" name="page" value="dashboard">
                <label for="dash-bulan" class="sr-only">Pilih bulan analisis</label>
                <input id="dash-bulan" name="bulan" type="month" value="<?= e($selectedMonth) ?>">
                <button type="submit" class="btn btn-light">Tampilkan</button>
              </form>
              <a class="btn btn-primary" href="index.php?page=transactions">+ Tambah transaksi</a>
            </div>
          </div>

          <?php
            $dashTotalBudget = $budgetOverview['total_budget'];
            $dashOverCats = $budgetOverview['over_categories'];
            $dashWarnCats = $budgetOverview['warning_categories'];
            $hasDashDanger = ($dashTotalBudget['status'] === 'over' || count($dashOverCats) > 0);
            $hasDashWarning = ($dashTotalBudget['status'] === 'warning' || count($dashWarnCats) > 0);
          ?>
          <?php if ($hasDashDanger): ?>
            <section class="budget-banner budget-banner-danger" role="alert">
              <div class="budget-banner-head">
                <strong>&#9888; Peringatan: Pengeluaran Melebihi Budget (<?= e($selectedMonthLabel) ?>)</strong>
                <a class="btn btn-light btn-sm" href="index.php?page=budgets&amp;bulan=<?= e($selectedMonth) ?>">Kelola Budget</a>
              </div>
              <ul class="budget-banner-list">
                <?php if ($dashTotalBudget['status'] === 'over'): ?>
                  <li>
                    Total pengeluaran bulan ini <strong><?= rupiah($dashTotalBudget['spent']) ?></strong> melewati target
                    <strong><?= rupiah($dashTotalBudget['limit']) ?></strong>
                    (lebih <strong><?= rupiah($dashTotalBudget['exceeded']) ?></strong>).
                  </li>
                <?php endif; ?>
                <?php foreach ($dashOverCats as $oc): ?>
                  <li>
                    Kategori <strong><?= e($oc['nama_kategori']) ?></strong>: terpakai
                    <strong><?= rupiah($oc['spent']) ?></strong> dari budget
                    <strong><?= rupiah($oc['limit']) ?></strong>
                    (lebih <strong><?= rupiah($oc['exceeded']) ?></strong>).
                  </li>
                <?php endforeach; ?>
              </ul>
            </section>
          <?php elseif ($hasDashWarning): ?>
            <section class="budget-banner budget-banner-warning" role="status">
              <div class="budget-banner-head">
                <strong>&#9889; Perhatian: Budget Hampir Habis (<?= e($selectedMonthLabel) ?>)</strong>
                <a class="btn btn-light btn-sm" href="index.php?page=budgets&amp;bulan=<?= e($selectedMonth) ?>">Lihat Budget</a>
              </div>
              <ul class="budget-banner-list">
                <?php if ($dashTotalBudget['status'] === 'warning'): ?>
                  <li>
                    Total pengeluaran sudah mencapai <strong><?= number_format($dashTotalBudget['percent'], 0, ',', '.') ?>%</strong>
                    dari budget bulanan (sisa <strong><?= rupiah($dashTotalBudget['remaining']) ?></strong>).
                  </li>
                <?php endif; ?>
                <?php foreach ($dashWarnCats as $wc): ?>
                  <li>
                    Kategori <strong><?= e($wc['nama_kategori']) ?></strong> sudah terpakai
                    <strong><?= number_format($wc['percent'], 0, ',', '.') ?>%</strong>
                    (sisa <strong><?= rupiah($wc['remaining']) ?></strong>).
                  </li>
                <?php endforeach; ?>
              </ul>
            </section>
          <?php endif; ?>

          <section class="summary-grid">
            <article class="summary-card balance-card">
              <span>Total saldo</span>
              <h2><?= rupiah($balance) ?></h2>
              <small>Saldo dari seluruh transaksi</small>
            </article>
            <article class="summary-card">
              <span>Total pemasukan</span>
              <h2 class="green"><?= rupiah($totals['pemasukan']) ?></h2>
              <small>Bulan <?= e($selectedMonthLabel) ?>: <?= rupiah($monthTotals['pemasukan']) ?></small>
            </article>
            <article class="summary-card">
              <span>Total pengeluaran</span>
              <h2 class="red"><?= rupiah($totals['pengeluaran']) ?></h2>
              <small>Bulan <?= e($selectedMonthLabel) ?>: <?= rupiah($monthTotals['pengeluaran']) ?></small>
            </article>
          </section>

          <section class="insight-grid" aria-label="Insight keuangan bulan terpilih">
            <article class="insight-card">
              <span>Arus kas <?= e($selectedMonthLabel) ?></span>
              <strong class="<?= $monthTotals['selisih'] >= 0 ? 'green' : 'red' ?>">
                <?= $monthTotals['selisih'] >= 0 ? '+' : '' ?><?= rupiah($monthTotals['selisih']) ?>
              </strong>
              <small><?= (int)$monthTotals['jumlah_transaksi'] ?> transaksi bulan ini</small>
            </article>
            <article class="insight-card">
              <span>Rasio tabungan</span>
              <?php if ($savingRate === null): ?>
                <strong class="muted">-</strong>
                <small>Belum ada pemasukan bulan ini</small>
              <?php else: ?>
                <strong class="<?= $savingRate >= 20 ? 'green' : ($savingRate >= 0 ? 'warn-text' : 'red') ?>">
                  <?= number_format($savingRate, 1, ',', '.') ?>%
                </strong>
                <small><?= e($savingStatus) ?></small>
              <?php endif; ?>
            </article>
            <article class="insight-card">
              <span>Rata-rata pengeluaran / hari</span>
              <strong><?= rupiah($dailyAvgExpense) ?></strong>
              <small>Dihitung dari <?= (int)$daysElapsed ?> hari di bulan ini</small>
            </article>
            <article class="insight-card">
              <span>Kategori terboros</span>
              <?php if ($comparison['top_expense_category']): ?>
                <strong><?= e($comparison['top_expense_category']['nama_kategori']) ?></strong>
                <small>
                  <?= rupiah($comparison['top_expense_category']['nominal']) ?>
                  (<?= number_format($comparison['top_expense_category']['share_pct'], 1, ',', '.') ?>%)
                </small>
              <?php else: ?>
                <strong class="muted">-</strong>
                <small>Belum ada pengeluaran bulan ini</small>
              <?php endif; ?>
            </article>
          </section>

          <div class="analysis-grid">
            <section class="panel">
              <div class="panel-head">
                <div>
                  <h3>Perbandingan pengeluaran per kategori</h3>
                  <p class="muted"><?= e($selectedMonthLabel) ?> vs <?= e($prevMonthLabel) ?></p>
                </div>
                <span class="pill pill-red"><?= rupiah($comparison['total_expense']) ?></span>
              </div>

              <?php if (!$comparison['expense_items']): ?>
                <p class="empty-state">Belum ada pengeluaran pada bulan <?= e($selectedMonthLabel) ?>.</p>
              <?php else: ?>
                <div class="comp-list">
                  <?php foreach ($comparison['expense_items'] as $item): ?>
                    <div class="comp-row">
                      <div class="comp-row-top">
                        <div class="comp-name-wrap">
                          <strong><?= e($item['nama_kategori']) ?></strong>
                          <small class="muted"><?= (int)$item['jumlah_transaksi'] ?>x</small>
                          <?php if ($item['budget_status'] === 'over'): ?>
                            <span class="pill pill-red">Over Budget</span>
                          <?php elseif ($item['budget_status'] === 'warning'): ?>
                            <span class="pill pill-warn">Hampir Habis</span>
                          <?php endif; ?>
                        </div>
                        <div class="comp-amount-wrap">
                          <strong><?= rupiah($item['nominal']) ?></strong>
                          <small class="muted"><?= number_format($item['share_pct'], 1, ',', '.') ?>%</small>
                        </div>
                      </div>
                      <div class="comp-bar-track">
                        <div class="comp-bar-fill comp-expense<?= $item['budget_status'] === 'over' ? ' is-over' : '' ?>" style="width: <?= number_format(max(2.0, min(100.0, $item['share_pct'])), 1, '.', '') ?>%"></div>
                      </div>
                      <div class="comp-row-meta">
                        <?php if ($item['trend_status'] === 'up'): ?>
                          <span class="trend-up">&#9650; +<?= number_format($item['trend_pct'], 0, ',', '.') ?>% vs bln lalu</span>
                        <?php elseif ($item['trend_status'] === 'down'): ?>
                          <span class="trend-down">&#9660; -<?= number_format($item['trend_pct'], 0, ',', '.') ?>% vs bln lalu</span>
                        <?php elseif ($item['trend_status'] === 'new'): ?>
                          <span class="trend-neutral">Baru di bulan ini</span>
                        <?php else: ?>
                          <span class="trend-neutral">Sama seperti bulan lalu</span>
                        <?php endif; ?>

                        <?php if ($item['batas_anggaran'] !== null && $item['batas_anggaran'] > 0): ?>
                          <span class="muted">
                            Budget: <?= rupiah($item['batas_anggaran']) ?>
                            (<?= e(format_percent((float)$item['budget_pct'], 0)) ?>)
                          </span>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </section>

            <div class="analysis-side">
              <section class="panel">
                <div class="panel-head">
                  <div>
                    <h3>Status budget bulan ini</h3>
                    <p class="muted"><?= e($selectedMonthLabel) ?></p>
                  </div>
                  <a href="index.php?page=budgets&amp;bulan=<?= e($selectedMonth) ?>">Atur &rarr;</a>
                </div>

                <?php if (!$budgetOverview['has_any_budget']): ?>
                  <p class="empty-state">
                    Belum ada batas budget yang diatur.
                    <a href="index.php?page=budgets">Atur budget sekarang</a> agar otomatis mendapat peringatan saat pengeluaran berlebih.
                  </p>
                <?php else: ?>
                  <?php if ($dashTotalBudget['has_limit']): ?>
                    <?php $tBarClass = $dashTotalBudget['status'] === 'over' ? 'is-over' : ($dashTotalBudget['status'] === 'warning' ? 'is-warn' : 'is-ok'); ?>
                    <div class="budget-mini-card">
                      <div class="comp-row-top">
                        <strong>Target total bulanan</strong>
                        <span class="pill <?= $dashTotalBudget['status'] === 'over' ? 'pill-red' : ($dashTotalBudget['status'] === 'warning' ? 'pill-warn' : 'pill-green') ?>">
                          <?= e($dashTotalBudget['label']) ?>
                        </span>
                      </div>
                      <div class="progress-track">
                        <div class="progress-fill <?= $tBarClass ?>" style="width: <?= number_format($dashTotalBudget['bar_percent'], 1, '.', '') ?>%"></div>
                      </div>
                      <div class="comp-row-meta">
                        <span><?= rupiah($dashTotalBudget['spent']) ?> / <?= rupiah($dashTotalBudget['limit']) ?></span>
                        <strong><?= e(format_percent((float)$dashTotalBudget['percent'], 0)) ?></strong>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if ($budgetOverview['budgeted_categories']): ?>
                    <div class="comp-list budget-mini-list">
                      <?php foreach (array_slice($budgetOverview['budgeted_categories'], 0, 5) as $bc): ?>
                        <?php $cBarClass = $bc['status'] === 'over' ? 'is-over' : ($bc['status'] === 'warning' ? 'is-warn' : 'is-ok'); ?>
                        <div class="comp-row">
                          <div class="comp-row-top">
                            <strong><?= e($bc['nama_kategori']) ?></strong>
                            <span class="small-num <?= $bc['status'] === 'over' ? 'red' : ($bc['status'] === 'warning' ? 'warn-text' : 'green') ?>">
                              <?= e(format_percent((float)$bc['percent'], 0)) ?>
                            </span>
                          </div>
                          <div class="progress-track">
                            <div class="progress-fill <?= $cBarClass ?>" style="width: <?= number_format($bc['bar_percent'], 1, '.', '') ?>%"></div>
                          </div>
                          <div class="comp-row-meta">
                            <span class="muted"><?= rupiah($bc['spent']) ?> / <?= rupiah($bc['limit']) ?></span>
                            <?php if ($bc['status'] === 'over'): ?>
                              <span class="red">Lebih <?= rupiah($bc['exceeded']) ?></span>
                            <?php else: ?>
                              <span class="muted">Sisa <?= rupiah($bc['remaining']) ?></span>
                            <?php endif; ?>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                <?php endif; ?>
              </section>

              <section class="panel">
                <div class="panel-head">
                  <div>
                    <h3>Sumber pemasukan per kategori</h3>
                    <p class="muted"><?= e($selectedMonthLabel) ?></p>
                  </div>
                  <span class="pill pill-green"><?= rupiah($comparison['total_income']) ?></span>
                </div>

                <?php if (!$comparison['income_items']): ?>
                  <p class="empty-state">Belum ada pemasukan pada bulan <?= e($selectedMonthLabel) ?>.</p>
                <?php else: ?>
                  <div class="comp-list">
                    <?php foreach ($comparison['income_items'] as $inc): ?>
                      <div class="comp-row">
                        <div class="comp-row-top">
                          <div>
                            <strong><?= e($inc['nama_kategori']) ?></strong>
                            <small class="muted"><?= (int)$inc['jumlah_transaksi'] ?>x</small>
                          </div>
                          <div class="comp-amount-wrap">
                            <strong class="green"><?= rupiah($inc['nominal']) ?></strong>
                            <small class="muted"><?= number_format($inc['share_pct'], 1, ',', '.') ?>%</small>
                          </div>
                        </div>
                        <div class="comp-bar-track">
                          <div class="comp-bar-fill comp-income" style="width: <?= number_format(max(2.0, min(100.0, $inc['share_pct'])), 1, '.', '') ?>%"></div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </section>
            </div>
          </div>

          <section class="panel chart-panel">
            <div class="panel-head">
              <div>
                <h3>Ringkasan 6 bulan</h3>
                <p class="muted">Perbandingan pemasukan dan pengeluaran 6 bulan terakhir</p>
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
