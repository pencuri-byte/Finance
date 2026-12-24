<?php
declare(strict_types=1);

class RateLimitModel {
    private static function hashKey(string $rawKey): string {
        return hash('sha256', strtolower(trim($rawKey)));
    }

    private static function fallbackCheck(string $scope, string $hashedKey, int $windowSeconds): ?int {
        $now = time();
        $state = $_SESSION['_rl_fallback'][$scope][$hashedKey] ?? null;
        if (!is_array($state)) {
            return null;
        }
        $lockedUntil = (int)($state['locked_until'] ?? 0);
        if ($lockedUntil > $now) {
            return $lockedUntil - $now;
        }
        $firstAt = (int)($state['first_at'] ?? 0);
        if ($firstAt > 0 && ($now - $firstAt) > $windowSeconds) {
            unset($_SESSION['_rl_fallback'][$scope][$hashedKey]);
        }
        return null;
    }

    private static function fallbackHit(
        string $scope,
        string $hashedKey,
        int $maxAttempts,
        int $windowSeconds,
        int $lockSeconds
    ): ?int {
        $now = time();
        $state = $_SESSION['_rl_fallback'][$scope][$hashedKey] ?? [
            'attempts' => 0,
            'first_at' => $now,
            'locked_until' => 0,
        ];
        if ((int)$state['first_at'] <= 0 || ($now - (int)$state['first_at']) > $windowSeconds) {
            $state = ['attempts' => 0, 'first_at' => $now, 'locked_until' => 0];
        }
        $state['attempts'] = (int)$state['attempts'] + 1;
        $lockedFor = null;
        if ($state['attempts'] >= $maxAttempts) {
            $state['locked_until'] = $now + $lockSeconds;
            $lockedFor = $lockSeconds;
        }
        $_SESSION['_rl_fallback'][$scope][$hashedKey] = $state;
        return $lockedFor;
    }

    public static function check(PDO $pdo, string $scope, string $rawKey, int $windowSeconds): ?int {
        $hashedKey = self::hashKey($rawKey);
        try {
            $stmt = $pdo->prepare(
                'SELECT attempts, first_attempt_at, locked_until
                 FROM rate_limits
                 WHERE scope = ? AND rate_key = ?
                 LIMIT 1'
            );
            $stmt->execute([$scope, $hashedKey]);
            $row = $stmt->fetch();
            if (!$row) {
                return null;
            }

            $now = time();
            $lockedUntil = !empty($row['locked_until']) ? strtotime((string)$row['locked_until']) : 0;
            if ($lockedUntil !== false && $lockedUntil > $now) {
                return $lockedUntil - $now;
            }

            $firstAt = !empty($row['first_attempt_at']) ? strtotime((string)$row['first_attempt_at']) : 0;
            if ($firstAt !== false && $firstAt > 0 && ($now - $firstAt) > $windowSeconds) {
                $del = $pdo->prepare('DELETE FROM rate_limits WHERE scope = ? AND rate_key = ?');
                $del->execute([$scope, $hashedKey]);
            }
            return null;
        } catch (PDOException $e) {
            return self::fallbackCheck($scope, $hashedKey, $windowSeconds);
        }
    }

    public static function hit(
        PDO $pdo,
        string $scope,
        string $rawKey,
        int $maxAttempts,
        int $windowSeconds,
        int $lockSeconds
    ): ?int {
        $hashedKey = self::hashKey($rawKey);
        $now = time();
        $nowStr = date('Y-m-d H:i:s', $now);

        try {
            if (random_int(1, 20) === 1) {
                $cutoff = date('Y-m-d H:i:s', $now - 86400);
                $prune = $pdo->prepare('DELETE FROM rate_limits WHERE updated_at < ?');
                $prune->execute([$cutoff]);
            }

            $stmt = $pdo->prepare(
                'SELECT id_limit, attempts, first_attempt_at
                 FROM rate_limits
                 WHERE scope = ? AND rate_key = ?
                 LIMIT 1'
            );
            $stmt->execute([$scope, $hashedKey]);
            $row = $stmt->fetch();

            if (!$row) {
                $attempts = 1;
                $lockedUntilStr = $attempts >= $maxAttempts ? date('Y-m-d H:i:s', $now + $lockSeconds) : null;
                $ins = $pdo->prepare(
                    'INSERT INTO rate_limits (scope, rate_key, attempts, first_attempt_at, locked_until, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([$scope, $hashedKey, $attempts, $nowStr, $lockedUntilStr, $nowStr]);
                return $attempts >= $maxAttempts ? $lockSeconds : null;
            }

            $firstAt = !empty($row['first_attempt_at']) ? strtotime((string)$row['first_attempt_at']) : 0;
            if ($firstAt === false || $firstAt <= 0 || ($now - $firstAt) > $windowSeconds) {
                $attempts = 1;
                $newFirstStr = $nowStr;
            } else {
                $attempts = (int)$row['attempts'] + 1;
                $newFirstStr = (string)$row['first_attempt_at'];
            }

            $lockedFor = null;
            $lockedUntilStr = null;
            if ($attempts >= $maxAttempts) {
                $lockedFor = $lockSeconds;
                $lockedUntilStr = date('Y-m-d H:i:s', $now + $lockSeconds);
            }

            $upd = $pdo->prepare(
                'UPDATE rate_limits
                 SET attempts = ?, first_attempt_at = ?, locked_until = ?, updated_at = ?
                 WHERE id_limit = ?'
            );
            $upd->execute([$attempts, $newFirstStr, $lockedUntilStr, $nowStr, (int)$row['id_limit']]);
            return $lockedFor;
        } catch (PDOException $e) {
            return self::fallbackHit($scope, $hashedKey, $maxAttempts, $windowSeconds, $lockSeconds);
        }
    }

    public static function clear(PDO $pdo, string $scope, string $rawKey): void {
        $hashedKey = self::hashKey($rawKey);
        unset($_SESSION['_rl_fallback'][$scope][$hashedKey]);
        try {
            $del = $pdo->prepare('DELETE FROM rate_limits WHERE scope = ? AND rate_key = ?');
            $del->execute([$scope, $hashedKey]);
        } catch (PDOException $e) {
            // Abaikan bila tabel rate_limits belum tersedia.
        }
    }
}
