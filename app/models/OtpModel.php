<?php
declare(strict_types=1);

class OtpModel {
    public static function createCode(
        PDO $pdo,
        int $userId,
        string $email,
        string $otpHash,
        string $purpose,
        int $expiryMinutes
    ): void {
        $safeMinutes = max(1, min(60, $expiryMinutes));
        self::deleteByPurpose($pdo, $userId, $purpose);

        $stmt = $pdo->prepare(
            "INSERT INTO otp_codes (id_user, email_tujuan, otp_hash, tujuan, expired_at)
             VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL {$safeMinutes} MINUTE))"
        );
        $stmt->execute([$userId, $email, $otpHash, $purpose]);
    }

    public static function getLatest(PDO $pdo, int $userId, string $purpose): ?array {
        $stmt = $pdo->prepare(
            'SELECT id_otp, email_tujuan, otp_hash, percobaan, (expired_at >= NOW()) AS masih_berlaku
             FROM otp_codes
             WHERE id_user = ? AND tujuan = ?
             ORDER BY id_otp DESC
             LIMIT 1'
        );
        $stmt->execute([$userId, $purpose]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function incrementAttempts(PDO $pdo, int $otpId): void {
        $stmt = $pdo->prepare('UPDATE otp_codes SET percobaan = percobaan + 1 WHERE id_otp = ?');
        $stmt->execute([$otpId]);
    }

    public static function deleteByPurpose(PDO $pdo, int $userId, string $purpose): void {
        $stmt = $pdo->prepare('DELETE FROM otp_codes WHERE id_user = ? AND tujuan = ?');
        $stmt->execute([$userId, $purpose]);
    }

    public static function deleteAllForUser(PDO $pdo, int $userId): void {
        $stmt = $pdo->prepare('DELETE FROM otp_codes WHERE id_user = ?');
        $stmt->execute([$userId]);
    }
}
