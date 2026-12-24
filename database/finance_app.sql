CREATE DATABASE IF NOT EXISTS financenote CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE financenote;

CREATE TABLE pengguna (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(120) NULL UNIQUE,
  nama_user VARCHAR(100) NOT NULL,
  foto_profil VARCHAR(255) NULL DEFAULT NULL,
  batas_budget DECIMAL(15,2) NULL DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  tanggal_daftar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE otp_codes (
  id_otp INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  email_tujuan VARCHAR(120) NOT NULL,
  otp_hash VARCHAR(255) NOT NULL,
  tujuan ENUM('register','reset_password','login','bind_email') NOT NULL,
  percobaan TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expired_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_otp_pengguna FOREIGN KEY (id_user)
    REFERENCES pengguna(id_user) ON DELETE CASCADE,
  INDEX idx_otp_user_tujuan (id_user, tujuan)
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id_kategori INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  nama_kategori VARCHAR(50) NOT NULL,
  batas_anggaran DECIMAL(15,2) NULL DEFAULT NULL,
  CONSTRAINT fk_kategori_pengguna FOREIGN KEY (id_user)
    REFERENCES pengguna(id_user) ON DELETE CASCADE,
  UNIQUE KEY uq_kategori_user_nama (id_user, nama_kategori)
) ENGINE=InnoDB;

CREATE TABLE transaksi (
  id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  id_kategori INT NOT NULL,
  jenis ENUM('pemasukan','pengeluaran') NOT NULL,
  nominal DECIMAL(15,2) NOT NULL,
  tanggal DATE NOT NULL,
  keterangan VARCHAR(200) NULL,
  CONSTRAINT fk_transaksi_pengguna FOREIGN KEY (id_user)
    REFERENCES pengguna(id_user) ON DELETE CASCADE,
  CONSTRAINT fk_transaksi_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori(id_kategori) ON DELETE RESTRICT,
  INDEX idx_transaksi_user_tanggal (id_user, tanggal)
) ENGINE=InnoDB;

CREATE TABLE riwayat (
  id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  id_kategori INT NULL,
  id_transaksi INT NULL,
  aksi ENUM('tambah','ubah','hapus','tambah_kategori') NOT NULL,
  detail VARCHAR(255) NOT NULL,
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_riwayat_pengguna FOREIGN KEY (id_user)
    REFERENCES pengguna(id_user) ON DELETE CASCADE,
  CONSTRAINT fk_riwayat_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori(id_kategori) ON DELETE SET NULL,
  CONSTRAINT fk_riwayat_transaksi FOREIGN KEY (id_transaksi)
    REFERENCES transaksi(id_transaksi) ON DELETE SET NULL,
  INDEX idx_riwayat_user_tanggal (id_user, tanggal)
) ENGINE=InnoDB;

CREATE TABLE kategori_bawaan (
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

INSERT IGNORE INTO pengguna (username, email, nama_user, password, role, is_verified, is_active) VALUES
  ('admin', 'sisteminformasicatatankeuangan@gmail.com', 'Admin Sistem', '$2y$10$Ql0Qg6IwwwAL1/NgwbmI6.h5JAwPHB9h8x4b2Qyem2ruuE7qKN5GG', 'admin', 1, 1);

CREATE TABLE IF NOT EXISTS rate_limits (
  id_limit INT AUTO_INCREMENT PRIMARY KEY,
  scope VARCHAR(40) NOT NULL,
  rate_key CHAR(64) NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  first_attempt_at DATETIME NOT NULL,
  locked_until DATETIME NULL DEFAULT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rate_scope_key (scope, rate_key),
  INDEX idx_rate_updated (updated_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS security_logs (
  id_log INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NULL DEFAULT NULL,
  event_type VARCHAR(50) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  detail VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_seclog_pengguna FOREIGN KEY (id_user)
    REFERENCES pengguna(id_user) ON DELETE SET NULL,
  INDEX idx_seclog_created (created_at),
  INDEX idx_seclog_event (event_type)
) ENGINE=InnoDB;
