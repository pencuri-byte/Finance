# FinanceNote - Catatan Keuangan Pribadi

Aplikasi PHP native + MySQL berbasis arsitektur **MVC (Model–View–Controller)** dan **Include Layout Modular** untuk mencatat pemasukan, pengeluaran, kategori, budget bulanan dengan peringatan *over-budget*, perbandingan antar kategori di dashboard, riwayat aktivitas, OTP SMTP Gmail, pencarian & filter transaksi, export CSV, dark mode, dan pengaturan profil.

## Teknologi & Standar Modul
- **Arsitektur (Modul 2025 Bab 12.1 & 13.1):** Pemisahan tegas antara **Model** (`app/models/`), **View** + Layout Include (`app/views/`), dan **Controller** (`app/controllers/`), dengan `index.php` sebagai *Front Controller*.
- **Frontend (Modul 2026):** HTML5 semantik, form aksesibel (`<label for>` ↔ `id`), CSS3 Flexbox/Grid *mobile-first* dengan Dark Mode (`data-theme="dark"`), JavaScript DOM/Event/validasi real-time, dan `fetch()` JSON API.
- **Backend & Database:** PHP native 8.1+, PDO *prepared statements*, session & upload file (`finfo` MIME + proteksi `.htaccess`), MySQL/MariaDB, native STARTTLS SMTP client (Gmail).
- **Keamanan:** `password_hash`/`password_verify`, OTP hash dengan batas percobaan & masa berlaku, konfigurasi rahasia di `.env` (dikecualikan oleh `.gitignore`), CSRF token, escaping `htmlspecialchars`, proteksi *CSV formula injection*, `session_regenerate_id`, dan proteksi folder `app/`, `database/`, serta `uploads/` via `.htaccess`.

## Struktur Folder MVC
```text
financenote/
├── api/
│   └── chart.php                      # REST JSON API grafik 6 bulan
├── app/
│   ├── .htaccess                      # Menolak akses HTTP langsung ke app/
│   ├── config/
│   │   ├── database.php               # Koneksi PDO MySQL dari .env
│   │   └── env.php                    # Loader file .env
│   ├── controllers/
│   │   ├── AuthController.php         # Login, Register, OTP, Lupa/Reset Password
│   │   ├── BudgetController.php       # Target total & budget per kategori
│   │   ├── CategoryController.php     # CRUD kategori + batas budget opsional
│   │   ├── DashboardController.php    # Ringkasan, insight, perbandingan kategori
│   │   ├── HistoryController.php      # Riwayat aktivitas akun
│   │   ├── SettingsController.php     # Foto profil, ganti nama, ubah password
│   │   └── TransactionController.php  # CRUD, filter, export CSV, peringatan budget
│   ├── helpers/
│   │   ├── functions.php              # Helper keamanan, format, flash, render_view()
│   │   └── mailer.php                 # Native STARTTLS SMTP client Gmail
│   ├── models/
│   │   ├── BudgetModel.php            # Perhitungan & peringatan over-budget
│   │   ├── CategoryModel.php          # Query kategori & statistik pengeluaran
│   │   ├── HistoryModel.php           # Log & query riwayat aktivitas
│   │   ├── OtpModel.php               # Query penyimpanan & verifikasi OTP
│   │   ├── SchemaModel.php            # Auto-migrasi skema database idempoten
│   │   ├── TransactionModel.php       # Query CRUD, perbandingan kategori, grafik 6 bln
│   │   └── UserModel.php              # Query pengguna, profil, dan budget bulanan
│   └── views/
│       ├── auth/
│       │   ├── forgot_password.php
│       │   ├── login.php
│       │   ├── otp.php
│       │   ├── register.php
│       │   └── reset_password.php
│       ├── budgets/index.php
│       ├── categories/index.php
│       ├── dashboard/index.php
│       ├── history/index.php
│       ├── layouts/
│       │   ├── auth_footer.php
│       │   ├── auth_header.php
│       │   ├── footer.php
│       │   ├── head.php
│       │   ├── sidebar.php
│       │   └── topbar.php
│       ├── settings/index.php
│       └── transactions/index.php
├── database/
│   ├── .htaccess
│   ├── finance_app.sql                # Skema database lengkap terbaru
│   ├── migration_otp.sql              # Migrasi OTP (database lama)
│   └── migration_v2_budget.sql        # Migrasi kolom foto_profil & budget (Laragon/Hosting)
├── frontend/assets/
│   ├── css/style.css                  # Styling responsif + Dark Mode (0 !important)
│   ├── js/app.js                      # Dark mode, validasi, live budget check, Fetch chart
│   └── uploads/
│       ├── .htaccess                  # Memblokir eksekusi skrip di folder upload
│       └── avatars/
├── .env.example                       # Template konfigurasi aman untuk GitHub
├── .gitignore                         # Mengecualikan .env & file upload avatar
├── .htaccess                          # DirectoryIndex index.php & proteksi dotfiles
├── index.php                          # Front Controller (router utama)
└── README.md
```

## Fitur Utama
1. **Autentikasi & Keamanan Akun:** Daftar akun dengan verifikasi OTP 6 digit via SMTP Gmail, Login langsung tanpa OTP ulang untuk akun terverifikasi, Lupa/Reset Password via OTP, dan Ubah Password.
2. **Kategori Bawaan & Shortcut:** 10 kategori awal otomatis disiapkan untuk akun baru. Dropdown kategori pada form Transaksi menyediakan opsi `+ Tambah kategori baru...` yang langsung membuka menu Kategori.
3. **Budget Bulanan & Peringatan Over-Budget:**
   - Target total budget bulanan dan budget bulanan per kategori (`?page=budgets` & opsional di form Kategori).
   - **4 titik peringatan otomatis:** Badge di topbar, banner merah/kuning di Dashboard/Transaksi/Budget, pesan flash spesifik setelah menyimpan pengeluaran, serta *live preview* di form Transaksi sebelum disimpan.
4. **Dashboard Informatif & Perbandingan Antar Kategori:**
   - Pemilih bulan analisis (`?page=dashboard&bulan=YYYY-MM`).
   - 4 kartu *Insight Keuangan Bulanan* (Arus Kas, Rasio Tabungan/*Saving Rate*, Rata-rata Pengeluaran/Hari, Kategori Terboros).
   - Bar perbandingan pengeluaran antar kategori (porsi `%`, tren vs bulan lalu, badge `Over Budget`).
   - Bar perbandingan sumber pemasukan antar kategori & ringkasan status budget.
   - Grafik perbandingan 6 bulan terakhir (Fetch JSON API + tooltip Rupiah).
5. **Transaksi, Search/Filter & Export CSV:** Filter periode **Semua / Harian / Mingguan / Bulanan**, pencarian kata kunci, filter jenis & kategori, ringkasan hasil filter, dan tombol **Export CSV** sesuai filter aktif.
6. **Dark Mode & Pengaturan Profil (`⚙`):** Mode Gelap/Terang tersimpan di `localStorage`, serta ganti foto profil, ganti nama, dan ubah password.

## Cara Menjalankan dengan Laragon / XAMPP
1. Simpan folder `financenote` di `C:/laragon/www/` (Laragon) atau `C:/xampp/htdocs/` (XAMPP).
2. Salin `.env.example` menjadi `.env`, lalu isi konfigurasi database dan kredensial SMTP Gmail (gunakan **App Password** 16 karakter pada `SMTP_PASS`).
3. Jalankan Apache dan MySQL/MariaDB.
4. Buka phpMyAdmin (`http://localhost/phpmyadmin`):
   - **Instalasi baru:** impor `database/finance_app.sql`.
   - **Database lama:** pilih database aplikasi Anda, lalu jalankan `database/migration_v2_budget.sql` (skema juga otomatis diperiksa oleh `SchemaModel::ensureSchema()` saat aplikasi dibuka).
5. Buka `http://localhost/financenote/` (atau `http://financenote.test/` pada Laragon).

## Dokumentasi API
- **Endpoint:** `GET /api/chart.php`
- **Tujuan:** Mengambil ringkasan pemasukan dan pengeluaran 6 bulan kalender terakhir milik user yang login.
- **Autentikasi:** Wajib login (session `user_id`), mengembalikan `401` jika belum login.
- **Response sukses (`200`):**
  ```json
  {
    "success": true,
    "message": "Data grafik berhasil diambil.",
    "data": [
      { "bulan": "2026-12", "label": "Desember 2026", "pemasukan": 1000000, "pengeluaran": 250000 }
    ]
  }
  ```
- **Response error (`401`/`405`/`500`):** `{ "success": false, "message": "...", "data": null }`
- **Client:** `frontend/assets/js/app.js` (`loadChart()` menggunakan `fetch()`).
