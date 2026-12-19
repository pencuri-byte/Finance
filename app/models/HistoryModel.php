<?php
declare(strict_types=1);

class HistoryModel {
    public static function log(
        PDO $pdo,
        int $userId,
        ?int $categoryId,
        ?int $transactionId,
        string $action,
        string $detail
    ): void {
        $stmt = $pdo->prepare(
            'INSERT INTO riwayat (id_user, id_kategori, id_transaksi, aksi, detail)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $categoryId, $transactionId, $action, mb_substr($detail, 0, 255)]);
    }

    public static function getRecentByUser(PDO $pdo, int $userId, int $limit = 100): array {
        $safeLimit = max(1, min(500, $limit));
        $stmt = $pdo->prepare(
            "SELECT r.*, k.nama_kategori
             FROM riwayat r
             LEFT JOIN kategori k ON r.id_kategori = k.id_kategori
             WHERE r.id_user = ?
             ORDER BY r.tanggal DESC, r.id_riwayat DESC
             LIMIT {$safeLimit}"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
