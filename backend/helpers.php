<?php
declare(strict_types=1);

require_once __DIR__ . '/config/env.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function rupiah(float|int|string $value): string {
    return 'Rp ' . number_format((float)$value, 0, ',', '.');
}

function redirect(string $url): never {
    header("Location: {$url}");
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        redirect('index.php?page=login');
    }
}

function mask_email(string $email): string {
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2) {
        return $email;
    }
    [$local, $domain] = $parts;
    $visible = mb_strlen($local) <= 2 ? mb_substr($local, 0, 1) : mb_substr($local, 0, 2);
    return $visible . '***@' . $domain;
}

function log_activity(PDO $pdo, int $userId, ?int $categoryId, ?int $transactionId,
                      string $action, string $detail): void {
    $stmt = $pdo->prepare(
        'INSERT INTO riwayat (id_user, id_kategori, id_transaksi, aksi, detail)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $categoryId, $transactionId, $action, $detail]);
}
