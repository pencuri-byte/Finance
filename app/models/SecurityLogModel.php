<?php
declare(strict_types=1);

class SecurityLogModel {
    public static function log(PDO $pdo, ?int $userId, string $eventType, string $detail): void {
        try {
            if (random_int(1, 50) === 1) {
                $cutoff = date('Y-m-d H:i:s', time() - (90 * 86400));
                $prune = $pdo->prepare('DELETE FROM security_logs WHERE created_at < ?');
                $prune->execute([$cutoff]);
            }

            $safeEvent = mb_substr(preg_replace('/[^a-z0-9_]/i', '_', trim($eventType)) ?? 'event', 0, 50);
            $safeDetail = mb_substr(trim($detail), 0, 255);
            $safeIp = mb_substr(client_ip(), 0, 45);

            $stmt = $pdo->prepare(
                'INSERT INTO security_logs (id_user, event_type, ip_address, detail)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $safeEvent, $safeIp, $safeDetail]);
        } catch (PDOException $e) {
            // Jangan menghentikan alur aplikasi jika logging gagal.
        }
    }

    public static function getRecentEvents(PDO $pdo, int $limit = 10): array {
        $safeLimit = max(1, min(50, $limit));
        try {
            $stmt = $pdo->query(
                "SELECT sl.id_log, sl.id_user, sl.event_type, sl.ip_address, sl.detail, sl.created_at,
                        p.username
                 FROM security_logs sl
                 LEFT JOIN pengguna p ON p.id_user = sl.id_user
                 ORDER BY sl.id_log DESC
                 LIMIT {$safeLimit}"
            );
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }
}
