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

function default_categories(): array {
    return [
        'Gaji',
        'Bonus',
        'Makan & Minum',
        'Transportasi',
        'Belanja',
        'Tagihan & Utilitas',
        'Pendidikan',
        'Kesehatan',
        'Hiburan',
        'Tabungan',
    ];
}

function ensure_profile_schema(PDO $pdo): void {
    if (!empty($_SESSION['_profile_schema_ok'])) {
        return;
    }

    try {
        $colPhoto = $pdo->query("SHOW COLUMNS FROM pengguna LIKE 'foto_profil'")->fetch();
        if (!$colPhoto) {
            $pdo->exec('ALTER TABLE pengguna ADD COLUMN foto_profil VARCHAR(255) NULL DEFAULT NULL AFTER nama_user');
        }
        $_SESSION['_profile_schema_ok'] = true;
    } catch (PDOException $e) {
        // Ignore if table or permissions are unavailable in current context.
    }
}

function seed_default_categories(PDO $pdo, int $userId): void {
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

    try {
        $pdo->beginTransaction();
        $ins = $pdo->prepare('INSERT INTO kategori (id_user, nama_kategori) VALUES (?, ?)');
        foreach (default_categories() as $catName) {
            $ins->execute([$userId, $catName]);
        }
        log_activity($pdo, $userId, null, null, 'tambah_kategori', 'Menyiapkan kategori bawaan awal');
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

function sync_user_session(PDO $pdo): void {
    if (empty($_SESSION['user_id'])) {
        return;
    }

    $userId = (int)$_SESSION['user_id'];
    ensure_profile_schema($pdo);

    if (empty($_SESSION['_categories_seeded'])) {
        seed_default_categories($pdo, $userId);
        $_SESSION['_categories_seeded'] = true;
    }

    if (!array_key_exists('foto_profil', $_SESSION)) {
        $stmt = $pdo->prepare('SELECT nama_user, username, foto_profil FROM pengguna WHERE id_user = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if ($row) {
            $_SESSION['nama_user'] = $row['nama_user'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['foto_profil'] = $row['foto_profil'] ?: null;
        } else {
            $_SESSION['foto_profil'] = null;
        }
    }
}

function render_avatar(?string $photoPath, ?string $namaUser, string $extraClass = ''): string {
    $cls = 'avatar' . ($extraClass !== '' ? ' ' . $extraClass : '');
    $cleanName = trim((string)$namaUser);
    $initial = strtoupper(mb_substr($cleanName !== '' ? $cleanName : 'U', 0, 1));

    if (is_string($photoPath) && $photoPath !== '' && str_starts_with($photoPath, 'frontend/assets/uploads/avatars/')) {
        $fullPath = __DIR__ . '/../' . $photoPath;
        if (is_file($fullPath)) {
            return '<div class="' . e($cls) . ' has-photo"><img src="' . e($photoPath) . '" alt="Foto profil ' . e($cleanName !== '' ? $cleanName : 'User') . '"></div>';
        }
    }

    return '<div class="' . e($cls) . '">' . e($initial) . '</div>';
}
