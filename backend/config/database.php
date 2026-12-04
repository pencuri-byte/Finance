<?php
declare(strict_types=1);

$host = 'localhost';
$db   = 'financenote';
$user = 'root';
$pass = ''; // Sesuaikan jika MySQL kamu memakai password.

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$db};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    exit('Koneksi database gagal. Periksa backend/config/database.php dan pastikan MySQL aktif.');
}
