<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

$host = env('DB_HOST', 'localhost');
$db   = env('DB_NAME', 'financenote');
$user = env('DB_USER', 'root');
$pass = env('DB_PASS', '');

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
    exit('Koneksi database gagal. Periksa konfigurasi .env / backend/config/database.php dan pastikan MySQL aktif.');
}
