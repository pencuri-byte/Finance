# FinanceNote - Catatan Keuangan Pribadi

Aplikasi PHP native + MySQL untuk mencatat pemasukan, pengeluaran, kategori, dan riwayat aktivitas.

## Teknologi
- Frontend: HTML5, CSS3 (Flexbox, Grid, responsive), JavaScript DOM/event.
- Backend: PHP native, PDO, session, validasi server.
- Database: MySQL/MariaDB.
- Keamanan: password_hash/password_verify, prepared statement, escaping output, CSRF token, session_regenerate_id.

## Struktur folder
```text
financenote/
├── backend/
│   ├── config/database.php
│   ├── controllers/
│   │   ├── auth.php
│   │   ├── categories.php
│   │   ├── dashboard.php
│   │   ├── history.php
│   │   └── transactions.php
│   └── helpers.php
├── database/finance_app.sql
├── frontend/assets/
│   ├── css/style.css
│   └── js/app.js
├── index.php
└── README.md
```

## Cara menjalankan dengan XAMPP
1. Ekstrak folder `financenote` ke `C:/xampp/htdocs/`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka `http://localhost/phpmyadmin`.
4. Pilih tab Import, lalu impor `database/finance_app.sql`.
5. Periksa username/password MySQL di `backend/config/database.php`.
6. Buka `http://localhost/financenote/`.
7. Pilih Daftar, buat akun, lalu login menggunakan username dan password.

## Alur penggunaan
1. Daftar akun dengan nama, username unik, dan password minimal 8 karakter.
2. Login menggunakan username dan password.
3. Buat kategori, misalnya Gaji, Makan, Transportasi, atau Tabungan.
4. Tambahkan transaksi pemasukan/pengeluaran.
5. Dashboard menghitung saldo = total pemasukan - total pengeluaran.
6. Riwayat mencatat aktivitas tambah, ubah, hapus transaksi dan penambahan kategori.

## Perbaikan desain database dari rancangan awal
- `VAR` bukan tipe data MySQL yang lengkap; gunakan `VARCHAR(n)`.
- Kolom password diperbesar menjadi `VARCHAR(255)` karena yang disimpan adalah hash, bukan password asli.
- Ditambahkan `username` yang unik untuk kebutuhan login username.
- `jenis` menggunakan ENUM agar nilainya konsisten.
- `nominal` memakai DECIMAL(15,2) agar nilai uang tidak memakai floating-point database.
- Riwayat diberi `id_user`, `aksi`, dan `detail`; foreign key transaksi/kategori memakai `ON DELETE SET NULL` agar jejak riwayat tetap tersimpan saat transaksi dihapus.
- Kategori yang sudah dipakai transaksi tidak dapat dihapus agar relasi transaksi tetap valid.

## Catatan pengujian sebelum dikumpulkan
Uji daftar akun, username duplikat, login benar/salah, akses dashboard tanpa login, logout, tambah/edit/hapus transaksi, validasi nominal, kategori yang dipakai transaksi, dan pemisahan data antar pengguna. Periksa juga tampilan pada mobile, tablet, dan desktop.
