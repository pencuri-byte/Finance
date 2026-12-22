-- Migrasi v3: Fitur Administrator (RBAC role, status aktif akun, dan tabel kategori bawaan).
-- Aman dijalankan di phpMyAdmin Laragon maupun InfinityFree (tanpa CREATE DATABASE / USE).
-- Pilih database aplikasi Anda terlebih dahulu sebelum menjalankan query ini.

ALTER TABLE pengguna
  ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER password;

ALTER TABLE pengguna
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER is_verified;

ALTER TABLE otp_codes
  MODIFY COLUMN tujuan ENUM('register','reset_password','login','bind_email') NOT NULL;

CREATE TABLE IF NOT EXISTS kategori_bawaan (
  id_bawaan INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(50) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO kategori_bawaan (nama_kategori) VALUES
  ('Gaji'),
  ('Bonus'),
  ('Makan & Minum'),
  ('Transportasi'),
  ('Belanja'),
  ('Tagihan & Utilitas'),
  ('Pendidikan'),
  ('Kesehatan'),
  ('Hiburan'),
  ('Tabungan');

-- Akun Administrator default (username: admin, password awal: AdminFinance123!).
-- Segera ubah password setelah login pertama melalui menu Mengatur Akun.
INSERT IGNORE INTO pengguna (username, email, nama_user, password, role, is_verified, is_active) VALUES
  ('admin', 'sisteminformasicatatankeuangan@gmail.com', 'Admin Sistem', '$2y$10$Ql0Qg6IwwwAL1/NgwbmI6.h5JAwPHB9h8x4b2Qyem2ruuE7qKN5GG', 'admin', 1, 1);

UPDATE pengguna
  SET role = 'admin', is_verified = 1, is_active = 1
  WHERE username = 'admin';
