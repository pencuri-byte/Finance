<?php
declare(strict_types=1);

require_once __DIR__ . '/HistoryModel.php';

class CategoryModel {
    public static function seedDefaultsIfNeeded(PDO $pdo, int $userId): void {
        $catCount = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE id_user = ?');
        $catCount->execute([$userId]);
        if ((int)$catCount->fetchColumn() > 0) {
            return;
        }

        $histCount = $pdo->prepare("SELECT COUNT(*) FROM riwayat WHERE id_user = ? AND aksi = 'tambah_kategori'");
        $histCount->execute([$userId]);
        if ((int)$histCount->fetchColumn() > 0) {
            return;
        }

        $defaults = [];
        try {
            $defStmt = $pdo->query('SELECT nama_kategori FROM kategori_bawaan ORDER BY id_bawaan ASC');
            if ($defStmt) {
                $defaults = array_values(array_filter(array_map('strval', $defStmt->fetchAll(PDO::FETCH_COLUMN))));
            }
        } catch (PDOException $e) {
            $defaults = [];
        }
        if (!$defaults) {
            $defaults = default_categories();
        }

        try {
            $pdo->beginTransaction();
            $ins = $pdo->prepare('INSERT IGNORE INTO kategori (id_user, nama_kategori) VALUES (?, ?)');
            foreach ($defaults as $catName) {
                $ins->execute([$userId, $catName]);
            }
            HistoryModel::log($pdo, $userId, null, null, 'tambah_kategori', 'Menyiapkan kategori bawaan awal');
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    public static function getAllByUser(PDO $pdo, int $userId): array {
        $stmt = $pdo->prepare('SELECT * FROM kategori WHERE id_user = ? ORDER BY nama_kategori ASC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function getAllWithStats(PDO $pdo, int $userId, string $yearMonth): array {
        $monthStart = is_valid_month($yearMonth) ? $yearMonth . '-01' : date('Y-m-01');
        $monthEnd = date('Y-m-t', strtotime($monthStart));

        $stmt = $pdo->prepare(
            "SELECT
                k.*,
                (SELECT COUNT(*) FROM transaksi t WHERE t.id_kategori = k.id_kategori) AS jumlah_transaksi,
                COALESCE((
                    SELECT SUM(t2.nominal)
                    FROM transaksi t2
                    WHERE t2.id_kategori = k.id_kategori
                      AND t2.id_user = k.id_user
                      AND t2.jenis = 'pengeluaran'
                      AND t2.tanggal BETWEEN ? AND ?
                ), 0) AS pengeluaran_bulan_ini
             FROM kategori k
             WHERE k.id_user = ?
             ORDER BY k.nama_kategori ASC"
        );
        $stmt->execute([$monthStart, $monthEnd, $userId]);
        return $stmt->fetchAll();
    }

    public static function findById(PDO $pdo, int $categoryId, int $userId): ?array {
        $stmt = $pdo->prepare('SELECT * FROM kategori WHERE id_kategori = ? AND id_user = ? LIMIT 1');
        $stmt->execute([$categoryId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(PDO $pdo, int $userId, string $name, ?float $budgetLimit = null): int {
        $stmt = $pdo->prepare('INSERT INTO kategori (id_user, nama_kategori, batas_anggaran) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $name, $budgetLimit]);
        return (int)$pdo->lastInsertId();
    }

    public static function update(PDO $pdo, int $categoryId, int $userId, string $name, ?float $budgetLimit = null): void {
        $stmt = $pdo->prepare(
            'UPDATE kategori SET nama_kategori = ?, batas_anggaran = ? WHERE id_kategori = ? AND id_user = ?'
        );
        $stmt->execute([$name, $budgetLimit, $categoryId, $userId]);
    }

    public static function updateBudgetLimit(PDO $pdo, int $categoryId, int $userId, ?float $budgetLimit): void {
        $stmt = $pdo->prepare('UPDATE kategori SET batas_anggaran = ? WHERE id_kategori = ? AND id_user = ?');
        $stmt->execute([$budgetLimit, $categoryId, $userId]);
    }

    public static function delete(PDO $pdo, int $categoryId, int $userId): void {
        $stmt = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ? AND id_user = ?');
        $stmt->execute([$categoryId, $userId]);
    }
}
