# FinanceNote - Catatan Keuangan Pribadi

Aplikasi PHP native + MySQL untuk mencatat pemasukan, pengeluaran, kategori, dan riwayat aktivitas.

## Teknologi
- Frontend: HTML5 semantik, CSS3 (Flexbox, Grid, mobile-first responsive), JavaScript DOM/event/validasi & Fetch API.
- Backend: PHP native, PDO, session, validasi server, JSON API endpoint.
- Database: MySQL/MariaDB.
- Keamanan: `password_hash`/`password_verify`, prepared statement, escaping output (`htmlspecialchars`), CSRF token, `session_regenerate_id`, proteksi folder via `.htaccess`.

## Struktur folder
```text
financenote/
├── api/
│   └── chart.php
├── backend/
│   ├── .htaccess
│   ├── config/database.php
│   ├── controllers/
│   │   ├── auth.php
│   │   ├── categories.php
│   │   ├── dashboard.php
│   │   ├── history.php
│   │   └── transactions.php
│   └── helpers.php
├── database/
│   ├── .htaccess
│   └── finance_app.sql
├── frontend/assets/
│   ├── css/style.css
│   └── js/app.js
├── index.php
└── README.md
```

## Cara menjalankan dengan Laragon / XAMPP
1. Simpan folder `financenote` di `C:/laragon/www/` (Laragon) atau `C:/xampp/htdocs/` (XAMPP).
2. Jalankan Apache dan MySQL/MariaDB.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`), lalu impor `database/finance_app.sql`.
4. Periksa konfigurasi username/password MySQL di `backend/config/database.php`.
5. Buka `http://localhost/financenote/` (atau `http://financenote.test/` pada Laragon).
6. Pilih **Daftar sekarang**, buat akun, lalu login menggunakan username dan password.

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
