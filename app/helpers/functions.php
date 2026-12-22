<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}
if (!defined('APP_PATH')) {
    define('APP_PATH', dirname(__DIR__));
}

require_once APP_PATH . '/config/env.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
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

function admin_otp_email(): string {
    $configured = strtolower(trim((string)env('ADMIN_OTP_EMAIL', 'sisteminformasicatatankeuangan@gmail.com')));
    if ($configured === '' || !filter_var($configured, FILTER_VALIDATE_EMAIL)) {
        return 'sisteminformasicatatankeuangan@gmail.com';
    }
    return $configured;
}

function is_admin(): bool {
    return !empty($_SESSION['user_id']) && (($_SESSION['role'] ?? 'user') === 'admin');
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        redirect('index.php?page=login');
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        set_flash('Akses ditolak. Halaman tersebut khusus Administrator.', 'danger');
        redirect('index.php?page=dashboard');
    }
}

function require_user(): void {
    require_login();
    if (is_admin()) {
        redirect('index.php?page=admin_users');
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

function is_valid_date(string $date): bool {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
        return false;
    }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

function is_valid_month(string $ym): bool {
    return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym);
}

function format_month_id(string $ym): string {
    if (!is_valid_month($ym)) {
        return $ym;
    }
    $months = [
        '01' => 'Januari',
        '02' => 'Februari',
        '03' => 'Maret',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Juni',
        '07' => 'Juli',
        '08' => 'Agustus',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember',
    ];
    [$year, $month] = explode('-', $ym);
    return ($months[$month] ?? $month) . ' ' . $year;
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

function asset_url(string $relativePath): string {
    $clean = ltrim($relativePath, '/');
    $fullPath = BASE_PATH . '/' . $clean;
    if (is_file($fullPath)) {
        $mtime = filemtime($fullPath);
        if ($mtime !== false) {
            return $clean . '?v=' . $mtime;
        }
    }
    return $clean;
}

function format_percent(float $percent, int $decimals = 0): string {
    if ($percent > 0.0 && $percent < 1.0) {
        return '< 1%';
    }
    return number_format($percent, $decimals, ',', '.') . '%';
}

function render_avatar(?string $photoPath, ?string $namaUser, string $extraClass = ''): string {
    $cls = 'avatar' . ($extraClass !== '' ? ' ' . $extraClass : '');
    $cleanName = trim((string)$namaUser);
    $words = preg_split('/\s+/', $cleanName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($words) >= 2) {
        $initial = strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
    } elseif (count($words) === 1) {
        $initial = strtoupper(mb_substr($words[0], 0, 1));
    } else {
        $initial = 'U';
    }

    if (is_string($photoPath) && $photoPath !== '' && str_starts_with($photoPath, 'frontend/assets/uploads/avatars/')) {
        $fullPath = BASE_PATH . '/' . $photoPath;
        if (is_file($fullPath)) {
            return '<div class="' . e($cls) . ' has-photo"><img src="' . e(asset_url($photoPath)) . '" alt="Foto profil ' . e($cleanName !== '' ? $cleanName : 'User') . '"></div>';
        }
    }

    return '<div class="' . e($cls) . '">' . e($initial) . '</div>';
}

function csv_safe_cell(string $value): string {
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $value;
    }
    return $value;
}

function set_flash(string $message, string $type = 'info'): void {
    $_SESSION['flash'] = $message;
    $_SESSION['flash_type'] = $type;
}

function pull_flash(): array {
    $message = (string)($_SESSION['flash'] ?? '');
    $type = (string)($_SESSION['flash_type'] ?? 'info');
    if (!in_array($type, ['info', 'success', 'warning', 'danger'], true)) {
        $type = 'info';
    }
    unset($_SESSION['flash'], $_SESSION['flash_type']);
    return ['message' => $message, 'type' => $type];
}

function parse_optional_budget(mixed $raw): array {
    $str = trim((string)$raw);
    if ($str === '') {
        return ['valid' => true, 'value' => null];
    }
    $clean = str_replace([',', ' '], '', $str);
    if (!is_numeric($clean)) {
        return ['valid' => false, 'value' => null];
    }
    $num = (float)$clean;
    if ($num < 0) {
        return ['valid' => false, 'value' => null];
    }
    if ($num == 0.0) {
        return ['valid' => true, 'value' => null];
    }
    if ($num > 9999999999999.99) {
        return ['valid' => false, 'value' => null];
    }
    return ['valid' => true, 'value' => round($num, 2)];
}

function render_view(string $view, array $data = [], string $layout = 'app'): void {
    $viewFile = APP_PATH . '/views/' . ltrim($view, '/') . '.php';
    if (!is_file($viewFile)) {
        http_response_code(500);
        exit('View tidak ditemukan: ' . e($view));
    }

    $flashData = pull_flash();
    if (!array_key_exists('flash', $data)) {
        $data['flash'] = $flashData['message'];
    }
    if (!array_key_exists('flashType', $data)) {
        $data['flashType'] = $flashData['type'];
    }
    $data['isAuthLayout'] = ($layout === 'auth');

    extract($data, EXTR_SKIP);

    require APP_PATH . '/views/layouts/head.php';
    if ($layout === 'auth') {
        require APP_PATH . '/views/layouts/auth_header.php';
        require $viewFile;
        require APP_PATH . '/views/layouts/auth_footer.php';
    } else {
        require APP_PATH . '/views/layouts/sidebar.php';
        require APP_PATH . '/views/layouts/topbar.php';
        require $viewFile;
        require APP_PATH . '/views/layouts/footer.php';
    }
}
