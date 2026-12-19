<?php
declare(strict_types=1);

require_once __DIR__ . '/../backend/config/database.php';
require_once __DIR__ . '/../backend/helpers.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method tidak diizinkan.',
        'data' => null
    ]);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Login diperlukan.',
        'data' => null
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
                SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE 0 END) AS pemasukan,
                SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal ELSE 0 END) AS pengeluaran
         FROM transaksi
         WHERE id_user = ? AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
         GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
         ORDER BY bulan ASC"
    );
    $stmt->execute([(int)$_SESSION['user_id']]);
    $rows = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'message' => 'Data grafik berhasil diambil.',
        'data' => $rows
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil data grafik.',
        'data' => null  
    ]);
}
