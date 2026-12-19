          <div class="page-heading">
            <div>
              <p class="eyebrow">AKTIVITAS AKUN</p>
              <h1>Riwayat</h1>
              <p class="muted">Catatan aktivitas transaksi, kategori, dan pengaturan budget.</p>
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
