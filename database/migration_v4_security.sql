-- Migrasi v4: Penguatan keamanan (tabel rate_limits & security_logs).
-- Aman dijalankan di phpMyAdmin Laragon maupun InfinityFree (tanpa CREATE DATABASE / USE).
-- Pilih database aplikasi Anda terlebih dahulu sebelum menjalankan query ini.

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
