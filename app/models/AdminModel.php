<?php
declare(strict_types=1);

class AdminModel {
    /**
     * Statistik ringkas untuk panel Admin.
     * Demi privasi, tidak ada query ke tabel transaksi, budget, atau riwayat pribadi pengguna.
     */
    public static function getUserStats(PDO $pdo): array {
        $stmt = $pdo->query(
            "SELECT
                COUNT(*) AS total_users,
                COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active_users,
                COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS inactive_users,
                COALESCE(SUM(CASE WHEN (email IS NULL OR TRIM(email) = '') THEN 1 ELSE 0 END), 0) AS need_email_users
             FROM pengguna
             WHERE role = 'user'"
        );
        $row = $stmt ? ($stmt->fetch() ?: []) : [];

        $defaultCatCount = 0;
        try {
            $defaultCatCount = (int)$pdo->query('SELECT COUNT(*) FROM kategori_bawaan')->fetchColumn();
        } catch (PDOException $e) {
            $defaultCatCount = 0;
        }

        return [
            'total_users' => (int)($row['total_users'] ?? 0),
            'active_users' => (int)($row['active_users'] ?? 0),
            'inactive_users' => (int)($row['inactive_users'] ?? 0),
            'need_email_users' => (int)($row['need_email_users'] ?? 0),
            'default_categories_count' => $defaultCatCount,
        ];
    }

    public static function getUsersFiltered(PDO $pdo, string $q = '', string $statusFilter = 'semua'): array {
        $where = ["role = 'user'"];
        $params = [];

        $cleanQ = trim($q);
        if ($cleanQ !== '') {
            $where[] = '(username LIKE ? OR nama_user LIKE ? OR COALESCE(email, \'\') LIKE ?)';
            $like = '%' . $cleanQ . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($statusFilter === 'aktif') {
            $where[] = 'is_active = 1';
        } elseif ($statusFilter === 'nonaktif') {
            $where[] = 'is_active = 0';
        } elseif ($statusFilter === 'perlu_email') {
            $where[] = "(email IS NULL OR TRIM(email) = '')";
        }

        $sql = 'SELECT id_user, username, email, nama_user, foto_profil, is_verified, is_active, tanggal_daftar
                FROM pengguna
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY tanggal_daftar DESC, id_user DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findRegularUserById(PDO $pdo, int $targetUserId): ?array {
        $stmt = $pdo->prepare(
            "SELECT id_user, username, email, nama_user, foto_profil, is_verified, is_active, tanggal_daftar
             FROM pengguna
             WHERE id_user = ? AND role = 'user'
             LIMIT 1"
        );
        $stmt->execute([$targetUserId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function setUserActiveStatus(PDO $pdo, int $targetUserId, bool $isActive): bool {
        $stmt = $pdo->prepare(
            "UPDATE pengguna
             SET is_active = ?
             WHERE id_user = ? AND role = 'user'"
        );
        $stmt->execute([$isActive ? 1 : 0, $targetUserId]);
        return $stmt->rowCount() > 0;
    }

    public static function isEmailUsedByOther(PDO $pdo, string $email, int $excludeUserId): bool {
        $stmt = $pdo->prepare('SELECT id_user FROM pengguna WHERE email = ? AND id_user <> ? LIMIT 1');
        $stmt->execute([strtolower(trim($email)), $excludeUserId]);
        return (bool)$stmt->fetch();
    }

    public static function updateUserRecoveryEmail(PDO $pdo, int $targetUserId, string $newEmail): void {
        $stmt = $pdo->prepare(
            "UPDATE pengguna
             SET email = ?, is_verified = 1
             WHERE id_user = ? AND role = 'user'"
        );
        $stmt->execute([strtolower(trim($newEmail)), $targetUserId]);
    }

    public static function getDefaultCategories(PDO $pdo): array {
        $stmt = $pdo->query('SELECT id_bawaan, nama_kategori, created_at FROM kategori_bawaan ORDER BY id_bawaan ASC');
        return $stmt ? $stmt->fetchAll() : [];
    }

    public static function findDefaultCategory(PDO $pdo, int $id): ?array {
        $stmt = $pdo->prepare('SELECT id_bawaan, nama_kategori, created_at FROM kategori_bawaan WHERE id_bawaan = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function createDefaultCategory(PDO $pdo, string $name): int {
        $stmt = $pdo->prepare('INSERT INTO kategori_bawaan (nama_kategori) VALUES (?)');
        $stmt->execute([$name]);
        return (int)$pdo->lastInsertId();
    }

    public static function updateDefaultCategory(PDO $pdo, int $id, string $name): void {
        $stmt = $pdo->prepare('UPDATE kategori_bawaan SET nama_kategori = ? WHERE id_bawaan = ?');
        $stmt->execute([$name, $id]);
    }

    public static function deleteDefaultCategory(PDO $pdo, int $id): void {
        $stmt = $pdo->prepare('DELETE FROM kategori_bawaan WHERE id_bawaan = ?');
        $stmt->execute([$id]);
    }
}
