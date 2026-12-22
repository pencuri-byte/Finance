# FinanceNote - Catatan Keuangan Pribadi

Aplikasi PHP native + MySQL berbasis arsitektur **MVC (Model–View–Controller)** dan **Include Layout Modular** untuk mencatat pemasukan, pengeluaran, kategori, budget bulanan dengan peringatan *over-budget*, perbandingan antar kategori di dashboard, riwayat aktivitas, OTP SMTP Gmail, pencarian & filter transaksi, export CSV, dark mode, pengaturan profil, serta **Panel Administrator** (login satu pintu dengan **wajib 2FA OTP setiap login Admin**).

## Teknologi & Keamanan
- **Arsitektur (Modul 2025 & 2026):** Pemisahan tegas antara **Model** (`app/models/`), **View** + Layout Include (`app/views/`), dan **Controller** (`app/controllers/`), dengan `index.php` sebagai *Front Controller*.
- **Frontend:** HTML5 semantik, form aksesibel (`<label for>` ↔ `id`), CSS3 Flexbox/Grid *mobile-first* dengan Dark Mode (`data-theme="dark"`), JavaScript DOM/Event/validasi real-time, dan `fetch()` JSON API.
- **Keamanan:** `password_hash`/`password_verify`, OTP hash dengan batas percobaan & masa berlaku, **2FA OTP wajib setiap login Admin** ke `ADMIN_OTP_EMAIL` (`sisteminformasicatatankeuangan@gmail.com`), RBAC (`role = 'user' | 'admin'`), rate-limit login gagal (5x → kunci 60 detik), cookie session `HttpOnly` + `SameSite=Lax`, `session_regenerate_id`, CSRF token, PDO *prepared statements*, escaping `htmlspecialchars`, proteksi *CSV formula injection*, `.env` di `.gitignore`, dan proteksi `.htaccess`.

## Struktur Folder MVC
```text
financenote/
├── api/
│   └── chart.php                      # REST JSON API grafik 6 bulan (khusus role user)
├── app/
│   ├── .htaccess                      # Menolak akses HTTP langsung ke app/
│   ├── config/                        # env.php, database.php
│   ├── controllers/
│   │   ├── AdminController.php        # Panel Admin: Kelola Akun, Kategori Bawaan, Akun Admin
│   │   ├── AuthController.php         # Login (+ 2FA OTP Admin), Register, OTP, Lupa/Reset
│   │   ├── BudgetController.php       # Target total & budget per kategori
│   │   ├── CategoryController.php     # CRUD kategori + batas budget opsional
│   │   ├── DashboardController.php    # Ringkasan, insight, perbandingan kategori
│   │   ├── HistoryController.php      # Riwayat aktivitas akun
│   │   ├── SettingsController.php     # Foto profil, ganti nama, ubah password
│   │   └── TransactionController.php  # CRUD, filter, export CSV, peringatan budget
│   ├── helpers/                       # functions.php, mailer.php
│   ├── models/
│   │   ├── AdminModel.php             # Query akun user & kategori bawaan (tanpa data transaksi)
│   │   ├── BudgetModel.php            # Perhitungan & peringatan over-budget
│   │   ├── CategoryModel.php          # Query kategori & seed dari kategori_bawaan
│   │   ├── HistoryModel.php           # Log & query riwayat aktivitas
│   │   ├── OtpModel.php               # Query penyimpanan & verifikasi OTP
│   │   ├── SchemaModel.php            # Auto-migrasi skema v3 & seed admin default
│   │   ├── TransactionModel.php       # Query CRUD, perbandingan kategori, grafik 6 bln
│   │   └── UserModel.php              # Query pengguna, role, status aktif, profil
│   └── views/
│       ├── admin/                     # users.php, categories.php, settings.php
│       ├── auth/                      # login, register, otp, forgot_password, reset_password
│       ├── budgets/index.php
│       ├── categories/index.php
│       ├── dashboard/index.php
│       ├── history/index.php
│       ├── layouts/                   # head, sidebar, topbar, footer, auth_header/footer
│       ├── settings/index.php
│       └── transactions/index.php
├── database/
│   ├── .htaccess
│   ├── finance_app.sql                # Skema database lengkap terbaru (v3)
│   ├── migration_otp.sql              # Migrasi OTP (database lama)
│   ├── migration_v2_budget.sql        # Migrasi foto_profil & budget
│   └── migration_v3_admin.sql         # Migrasi role, is_active, kategori_bawaan
├── frontend/assets/                   # style.css, app.js, uploads/avatars/
├── .env.example
├── .gitignore
├── .htaccess
├── index.php
└── README.md
```

## Alur Autentikasi & Panel Admin
- **Login Satu Pintu (`index.php?page=login`):**
  - **User biasa (`role = 'user'`):** masuk langsung ke **Dashboard** tanpa OTP ulang (selama aktif & sudah verifikasi email saat registrasi).
  - **Administrator (`role = 'admin'`):** setiap kali login **wajib verifikasi OTP 6 digit** yang dikirim ke `ADMIN_OTP_EMAIL` (`sisteminformasicatatankeuangan@gmail.com`) sebelum masuk ke **Panel Admin (`?page=admin_users`)**.
  - **Privasi Terjaga:** Panel Admin hanya mengelola status aktif/nonaktif akun pengguna, pemulihan email pengguna, daftar **Kategori Bawaan**, dan pengaturan akun Admin sendiri — **tanpa akses** ke data transaksi atau budget pribadi pengguna.
- **Akun Admin Awal (otomatis dibuat oleh `SchemaModel::ensureSchema()`):**
  - Username: `admin`
  - Password awal: nilai `ADMIN_DEFAULT_PASSWORD` di `.env` (default `AdminFinance123!` — segera ubah setelah login pertama melalui menu **Mengatur Akun**).

## Cara Menjalankan dengan Laragon / XAMPP
1. Simpan folder `financenote` di `C:/laragon/www/` (Laragon) atau `C:/xampp/htdocs/` (XAMPP).
2. Salin `.env.example` menjadi `.env`, lalu isi konfigurasi database dan kredensial SMTP Gmail (gunakan **App Password** 16 karakter pada `SMTP_PASS`).
3. Jalankan Apache dan MySQL/MariaDB.
4. Buka phpMyAdmin (`http://localhost/phpmyadmin`):
   - **Instalasi baru:** impor `database/finance_app.sql`.
   - **Database lama:** pilih database aplikasi Anda, lalu jalankan `database/migration_v3_admin.sql` (juga otomatis diperiksa oleh `SchemaModel::ensureSchema()`).
5. Buka `http://localhost/financenote/` (atau `http://financenote.test/` pada Laragon).

## Dokumentasi API
- **Endpoint:** `GET /api/chart.php`
- **Tujuan:** Mengambil ringkasan pemasukan dan pengeluaran 6 bulan kalender terakhir milik user yang login.
- **Autentikasi:** Wajib login sebagai `role = 'user'` (`401` jika belum login, `403` jika akun Administrator).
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
- **Client:** `frontend/assets/js/app.js` (`loadChart()` menggunakan `fetch()`).
