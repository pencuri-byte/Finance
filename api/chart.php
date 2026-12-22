<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/helpers/functions.php';
require_once APP_PATH . '/config/database.php';
require_once APP_PATH . '/models/TransactionModel.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method tidak diizinkan.',
        'data' => null,
    ]);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Login diperlukan.',
        'data' => null,
    ]);
    exit;
}

if (($_SESSION['role'] ?? 'user') !== 'user') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Akses data transaksi pribadi tidak diizinkan untuk akun Administrator.',
        'data' => null,
    ]);
    exit;
}

try {
    $rows = TransactionModel::getLastSixMonthsSummary($pdo, (int)$_SESSION['user_id']);
    echo json_encode([
        'success' => true,
        'message' => 'Data grafik berhasil diambil.',
        'data' => $rows,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil data grafik.',
        'data' => null,
    ]);
}
