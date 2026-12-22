<?php
declare(strict_types=1);

class UserModel {
    public static function findById(PDO $pdo, int $userId): ?array {
        $stmt = $pdo->prepare(
            'SELECT id_user, username, email, nama_user, foto_profil, batas_budget, password, role, is_verified, is_active, tanggal_daftar
             FROM pengguna
             WHERE id_user = ?
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByIdentifier(PDO $pdo, string $identifier): ?array {
        $clean = trim($identifier);
        $stmt = $pdo->prepare(
            'SELECT id_user, username, email, nama_user, foto_profil, batas_budget, password, role, is_verified, is_active
             FROM pengguna
             WHERE username = ? OR email = ?
             LIMIT 1'
        );
        $stmt->execute([$clean, strtolower($clean)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findMatchesByUsernameOrEmail(PDO $pdo, string $username, string $email): array {
        $stmt = $pdo->prepare('SELECT id_user, is_verified FROM pengguna WHERE username = ? OR email = ?');
        $stmt->execute([$username, strtolower($email)]);
        return $stmt->fetchAll();
    }

    public static function createUnverified(
        PDO $pdo,
        string $username,
        string $email,
        string $nama,
        string $passwordHash
    ): int {
        $stmt = $pdo->prepare(
            'INSERT INTO pengguna (username, email, nama_user, password, role, is_verified, is_active)
             VALUES (?, ?, ?, ?, \'user\', 0, 1)'
        );
        $stmt->execute([$username, strtolower($email), $nama, $passwordHash]);
        return (int)$pdo->lastInsertId();
    }

    public static function updateUnverified(
        PDO $pdo,
        int $userId,
        string $username,
        string $email,
        string $nama,
        string $passwordHash
    ): void {
        $stmt = $pdo->prepare(
            'UPDATE pengguna
             SET username = ?, email = ?, nama_user = ?, password = ?
             WHERE id_user = ?'
        );
        $stmt->execute([$username, strtolower($email), $nama, $passwordHash, $userId]);
    }

    public static function markVerified(PDO $pdo, int $userId): void {
        $stmt = $pdo->prepare('UPDATE pengguna SET is_verified = 1 WHERE id_user = ?');
        $stmt->execute([$userId]);
    }

    public static function updateName(PDO $pdo, int $userId, string $newName): void {
        $stmt = $pdo->prepare('UPDATE pengguna SET nama_user = ? WHERE id_user = ?');
        $stmt->execute([$newName, $userId]);
    }

    public static function updatePhoto(PDO $pdo, int $userId, ?string $photoPath): void {
        $stmt = $pdo->prepare('UPDATE pengguna SET foto_profil = ? WHERE id_user = ?');
        $stmt->execute([$photoPath, $userId]);
    }

    public static function updatePassword(PDO $pdo, int $userId, string $passwordHash, bool $verifyAccount = false): void {
        if ($verifyAccount) {
            $stmt = $pdo->prepare('UPDATE pengguna SET password = ?, is_verified = 1 WHERE id_user = ?');
        } else {
            $stmt = $pdo->prepare('UPDATE pengguna SET password = ? WHERE id_user = ?');
        }
        $stmt->execute([$passwordHash, $userId]);
    }

    public static function updateMonthlyBudget(PDO $pdo, int $userId, ?float $budget): void {
        $stmt = $pdo->prepare('UPDATE pengguna SET batas_budget = ? WHERE id_user = ?');
        $stmt->execute([$budget, $userId]);
    }
}
