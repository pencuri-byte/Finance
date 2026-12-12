# FinanceNote - Catatan Keuangan Pribadi

Aplikasi PHP native + MySQL untuk mencatat pemasukan, pengeluaran, kategori, dan riwayat aktivitas, dilengkapi verifikasi OTP registrasi, Lupa Password / Reset Password via SMTP Gmail, dan Ubah Password akun.

## Teknologi
- Frontend: HTML5 semantik, CSS3 (Flexbox, Grid, mobile-first responsive), JavaScript DOM/event/validasi & Fetch API.
- Backend: PHP native, PDO, session, validasi server, JSON API endpoint, native STARTTLS SMTP client.
- Database: MySQL/MariaDB.
- Keamanan: `password_hash`/`password_verify`, OTP hash (`password_hash`) dengan batas percobaan & masa berlaku, konfigurasi rahasia di `.env` (dikecualikan oleh `.gitignore`), prepared statement, escaping output (`htmlspecialchars`), CSRF token, `session_regenerate_id`, proteksi folder/dotfiles via `.htaccess`.

## Struktur folder
```text
financenote/
├── api/
│   └── chart.php
├── backend/
│   ├── .htaccess
│   ├── config/
│   │   ├── database.php
│   │   └── env.php
│   ├── controllers/
│   │   ├── account.php
│   │   ├── auth.php
│   │   ├── categories.php
│   │   ├── dashboard.php
│   │   ├── history.php
│   │   └── transactions.php
│   ├── helpers.php
│   └── mailer.php
├── database/
│   ├── .htaccess
│   ├── finance_app.sql
│   └── migration_otp.sql
├── frontend/assets/
│   ├── css/style.css
│   └── js/app.js
├── .env.example
├── .gitignore
├── .htaccess
├── index.php
└── README.md
```

## Cara menjalankan dengan Laragon / XAMPP
1. Simpan folder `financenote` di `C:/laragon/www/` (Laragon) atau `C:/xampp/htdocs/` (XAMPP).
2. Salin `.env.example` menjadi `.env`, lalu isi konfigurasi database dan kredensial SMTP Gmail (gunakan **App Password** 16 karakter pada `SMTP_PASS`).
3. Jalankan Apache dan MySQL/MariaDB.
4. Buka phpMyAdmin (`http://localhost/phpmyadmin`), lalu impor `database/finance_app.sql` (atau `database/migration_otp.sql` jika database lama sudah ada).
5. Buka `http://localhost/financenote/` (atau `http://financenote.test/` pada Laragon).
6. **Alur autentikasi:**
   - **Daftar akun baru**: mengisi form daftar lalu verifikasi OTP 6 digit dari email.
   - **Login**: masuk langsung ke Dashboard menggunakan username/email dan password tanpa OTP ulang (untuk akun yang sudah terverifikasi).
   - **Lupa / Reset Password**: klik **Lupa password?** di halaman Login, masukkan email/username, verifikasi OTP dari email, lalu buat password baru.
   - **Ubah Password**: tersedia di menu sidebar **Ubah Password** setelah login.

## Dokumentasi API
- **Endpoint:** `GET /api/chart.php`
- **Tujuan:** Mengambil ringkasan pemasukan dan pengeluaran 6 bulan terakhir milik user yang login.
- **Autentikasi:** Wajib login (session `user_id`), mengembalikan `401` jika belum login.
- **Response sukses (`200`):**
  ```json
  {
    "success": true,
    "message": "Data grafik berhasil diambil.",
    "data": [{ "bulan": "2026-12", "pemasukan": "1000000.00", "pengeluaran": "250000.00" }]
  }
  ```
- **Response error (`401`/`405`/`500`):** `{ "success": false, "message": "...", "data": null }`
- **Client:** `frontend/assets/js/app.js` (`loadChart()` menggunakan `fetch()`).
