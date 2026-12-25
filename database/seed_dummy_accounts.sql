-- Seeder Akun Dummy FinanceNote (Aman untuk Laragon & InfinityFree).
-- Tanpa CREATE DATABASE / USE: pilih database terlebih dahulu sebelum import / jalankan query.
-- Idempotent: aman dijalankan ulang tanpa membuat data duplikat.
--
-- Daftar kredensial akun dummy:
--   1. admin_demo  | AdminDemo123!  | role: admin (OTP demo tampil di layar)
--   2. budi_demo   | UserDemo123    | role: user  (Keuangan sehat, transaksi 6 bulan)
--   3. siti_demo   | UserDemo123    | role: user  (Over budget bulan berjalan)
--   4. dina_demo   | UserDemo123    | role: user  (Status "Perlu Email" untuk uji Admin)
--   5. fajar_demo  | UserDemo123    | role: user  (Status "Nonaktif" untuk uji Admin)

-- 1. Buat akun dummy (abaikan jika username sudah ada)
INSERT IGNORE INTO pengguna (username, email, nama_user, batas_budget, password, role, is_verified, is_active) VALUES
  ('admin_demo', 'admin.demo@financenote.local', 'Admin Demo (Penguji)', NULL, '$2y$10$G2iydYiBHYkvsumnhHfMCOzpbTvkD6hBtEflY0QQVMcmzGVdgP.i.', 'admin', 1, 1),
  ('budi_demo', 'budi.demo@example.com', 'Budi Santoso', 4000000.00, '$2y$10$v9ZqfrABphh9ILHhMYcKKO6EKdBlMcgGd8n9qQYdX.p5bJzY5BViC', 'user', 1, 1),
  ('siti_demo', 'siti.demo@example.com', 'Siti Rahma', 1500000.00, '$2y$10$v9ZqfrABphh9ILHhMYcKKO6EKdBlMcgGd8n9qQYdX.p5bJzY5BViC', 'user', 1, 1),
  ('dina_demo', NULL, 'Dina Nugroho', NULL, '$2y$10$v9ZqfrABphh9ILHhMYcKKO6EKdBlMcgGd8n9qQYdX.p5bJzY5BViC', 'user', 1, 1),
  ('fajar_demo', 'fajar.demo@example.com', 'Fajar Pratama', NULL, '$2y$10$v9ZqfrABphh9ILHhMYcKKO6EKdBlMcgGd8n9qQYdX.p5bJzY5BViC', 'user', 1, 0);

-- Pastikan status & role konsisten jika akun sudah pernah ada
UPDATE pengguna SET role = 'admin', is_verified = 1, is_active = 1 WHERE username = 'admin_demo';
UPDATE pengguna SET batas_budget = 4000000.00, is_verified = 1, is_active = 1 WHERE username = 'budi_demo';
UPDATE pengguna SET batas_budget = 1500000.00, is_verified = 1, is_active = 1 WHERE username = 'siti_demo';

-- 2. Kategori + budget per kategori untuk budi_demo
INSERT IGNORE INTO kategori (id_user, nama_kategori, batas_anggaran)
SELECT u.id_user, c.nama_kategori, c.batas_anggaran
FROM pengguna u
JOIN (
  SELECT 'Gaji' AS nama_kategori, NULL AS batas_anggaran
  UNION ALL SELECT 'Bonus', NULL
  UNION ALL SELECT 'Makan & Minum', 1200000.00
  UNION ALL SELECT 'Transportasi', 600000.00
  UNION ALL SELECT 'Belanja', 700000.00
  UNION ALL SELECT 'Tagihan & Utilitas', 800000.00
  UNION ALL SELECT 'Pendidikan', 500000.00
  UNION ALL SELECT 'Kesehatan', 400000.00
  UNION ALL SELECT 'Hiburan', 400000.00
  UNION ALL SELECT 'Tabungan', NULL
) c
WHERE u.username = 'budi_demo';

-- 3. Kategori + budget ketat untuk siti_demo (skenario Over Budget)
INSERT IGNORE INTO kategori (id_user, nama_kategori, batas_anggaran)
SELECT u.id_user, c.nama_kategori, c.batas_anggaran
FROM pengguna u
JOIN (
  SELECT 'Gaji' AS nama_kategori, NULL AS batas_anggaran
  UNION ALL SELECT 'Makan & Minum', 400000.00
  UNION ALL SELECT 'Belanja', 300000.00
  UNION ALL SELECT 'Transportasi', 300000.00
) c
WHERE u.username = 'siti_demo';

-- 4. Transaksi 6 bulan terakhir untuk budi_demo (hanya diisi jika belum ada transaksi)
INSERT INTO transaksi (id_user, id_kategori, jenis, nominal, tanggal, keterangan)
SELECT u.id_user, k.id_kategori, t.jenis, t.nominal, t.tanggal, t.keterangan
FROM pengguna u
JOIN (
  SELECT 'Gaji' AS kat, 'pemasukan' AS jenis, 5500000.00 AS nominal, DATE_SUB(CURDATE(), INTERVAL 5 MONTH) AS tanggal, 'Gaji bulanan (5 bulan lalu)' AS keterangan
  UNION ALL SELECT 'Makan & Minum', 'pengeluaran', 950000.00, DATE_SUB(CURDATE(), INTERVAL 5 MONTH), 'Belanja makan bulanan'
  UNION ALL SELECT 'Gaji', 'pemasukan', 5500000.00, DATE_SUB(CURDATE(), INTERVAL 4 MONTH), 'Gaji bulanan (4 bulan lalu)'
  UNION ALL SELECT 'Transportasi', 'pengeluaran', 450000.00, DATE_SUB(CURDATE(), INTERVAL 4 MONTH), 'BBM & parkir'
  UNION ALL SELECT 'Gaji', 'pemasukan', 5800000.00, DATE_SUB(CURDATE(), INTERVAL 3 MONTH), 'Gaji bulanan (3 bulan lalu)'
  UNION ALL SELECT 'Tagihan & Utilitas', 'pengeluaran', 720000.00, DATE_SUB(CURDATE(), INTERVAL 3 MONTH), 'Listrik & internet'
  UNION ALL SELECT 'Gaji', 'pemasukan', 5800000.00, DATE_SUB(CURDATE(), INTERVAL 2 MONTH), 'Gaji bulanan (2 bulan lalu)'
  UNION ALL SELECT 'Belanja', 'pengeluaran', 540000.00, DATE_SUB(CURDATE(), INTERVAL 2 MONTH), 'Kebutuhan rumah tangga'
  UNION ALL SELECT 'Gaji', 'pemasukan', 6000000.00, DATE_SUB(CURDATE(), INTERVAL 1 MONTH), 'Gaji bulan lalu'
  UNION ALL SELECT 'Makan & Minum', 'pengeluaran', 890000.00, DATE_SUB(CURDATE(), INTERVAL 1 MONTH), 'Konsumsi harian bulan lalu'
  UNION ALL SELECT 'Gaji', 'pemasukan', 6200000.00, CURDATE(), 'Gaji bulan berjalan'
  UNION ALL SELECT 'Bonus', 'pemasukan', 750000.00, CURDATE(), 'Bonus proyek freelance'
  UNION ALL SELECT 'Makan & Minum', 'pengeluaran', 680000.00, CURDATE(), 'Makan & minum bulan ini'
  UNION ALL SELECT 'Transportasi', 'pengeluaran', 320000.00, CURDATE(), 'Transport & bensin'
  UNION ALL SELECT 'Tagihan & Utilitas', 'pengeluaran', 610000.00, CURDATE(), 'Listrik, air & WiFi'
  UNION ALL SELECT 'Hiburan', 'pengeluaran', 250000.00, CURDATE(), 'Langganan streaming & nonton'
) t
JOIN kategori k ON k.id_user = u.id_user AND k.nama_kategori = t.kat
WHERE u.username = 'budi_demo'
  AND NOT EXISTS (SELECT 1 FROM transaksi ex WHERE ex.id_user = u.id_user);

-- 5. Transaksi Over Budget bulan berjalan untuk siti_demo (hanya diisi jika belum ada transaksi)
INSERT INTO transaksi (id_user, id_kategori, jenis, nominal, tanggal, keterangan)
SELECT u.id_user, k.id_kategori, t.jenis, t.nominal, t.tanggal, t.keterangan
FROM pengguna u
JOIN (
  SELECT 'Gaji' AS kat, 'pemasukan' AS jenis, 2500000.00 AS nominal, CURDATE() AS tanggal, 'Gaji bulanan' AS keterangan
  UNION ALL SELECT 'Makan & Minum', 'pengeluaran', 650000.00, CURDATE(), 'Makan di luar & kopi'
  UNION ALL SELECT 'Belanja', 'pengeluaran', 850000.00, CURDATE(), 'Belanja pakaian & aksesoris'
  UNION ALL SELECT 'Transportasi', 'pengeluaran', 420000.00, CURDATE(), 'Ojek online & tol'
) t
JOIN kategori k ON k.id_user = u.id_user AND k.nama_kategori = t.kat
WHERE u.username = 'siti_demo'
  AND NOT EXISTS (SELECT 1 FROM transaksi ex WHERE ex.id_user = u.id_user);

-- 6. Riwayat awal untuk budi_demo & siti_demo
INSERT INTO riwayat (id_user, id_kategori, id_transaksi, aksi, detail)
SELECT u.id_user, NULL, NULL, 'tambah', 'Data dummy transaksi awal dimuat untuk pengujian.'
FROM pengguna u
WHERE u.username IN ('budi_demo', 'siti_demo')
  AND NOT EXISTS (SELECT 1 FROM riwayat r WHERE r.id_user = u.id_user);
