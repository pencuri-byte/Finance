-- Migrasi v2: Penambahan kolom foto profil dan fitur budget bulanan.
-- Aman dijalankan di phpMyAdmin Laragon maupun InfinityFree (tanpa CREATE DATABASE / USE).
-- Pilih database aplikasi Anda terlebih dahulu sebelum menjalankan query ini.

ALTER TABLE pengguna
  ADD COLUMN foto_profil VARCHAR(255) NULL DEFAULT NULL AFTER nama_user;

ALTER TABLE pengguna
  ADD COLUMN batas_budget DECIMAL(15,2) NULL DEFAULT NULL AFTER foto_profil;

ALTER TABLE kategori
  ADD COLUMN batas_anggaran DECIMAL(15,2) NULL DEFAULT NULL AFTER nama_kategori;

-- Catatan: Jika muncul error #1060 Duplicate column name, kolom tersebut sudah ada dan aman diabaikan.
