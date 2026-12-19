<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers.php';
require_login();
sync_user_session($pdo);

$stmt = $pdo->prepare('SELECT r.*, k.nama_kategori FROM riwayat r LEFT JOIN kategori k ON r.id_kategori=k.id_kategori WHERE r.id_user=? ORDER BY r.tanggal DESC LIMIT 100');
$stmt->execute([(int)$_SESSION['user_id']]);
$history = $stmt->fetchAll();
