<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers.php';
require_login();
sync_user_session($pdo);

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE 0 END), 0) AS pemasukan,
        COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal ELSE 0 END), 0) AS pengeluaran
     FROM transaksi
     WHERE id_user = ?"
);
$stmt->execute([$userId]);
$totals = $stmt->fetch();
$balance = (float)$totals['pemasukan'] - (float)$totals['pengeluaran'];

$stmt = $pdo->prepare(
    'SELECT t.*, k.nama_kategori
     FROM transaksi t
     JOIN kategori k ON t.id_kategori = k.id_kategori
     WHERE t.id_user = ?
     ORDER BY t.tanggal DESC, t.id_transaksi DESC
     LIMIT 6'
);
$stmt->execute([$userId]);
$recent = $stmt->fetchAll();
