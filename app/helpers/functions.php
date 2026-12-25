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
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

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

function csp_nonce(): string {
    static $nonce = null;
    if ($nonce === null) {
        $nonce = base64_encode(random_bytes(16));
    }
    return $nonce;
}

function send_security_headers(bool $noStore = false): void {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    @header_remove('X-Powered-By');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin');

    $nonce = csp_nonce();
    $csp = "default-src 'self'; "
        . "script-src 'self' 'nonce-{$nonce}'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data: blob:; "
        . "connect-src 'self'; "
        . "form-action 'self'; "
        . "frame-ancestors 'none'; "
        . "base-uri 'self'; "
        . "object-src 'none'";
    header("Content-Security-Policy: {$csp}");

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    if ($noStore) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

send_security_headers(false);

function client_ip(): string {
    $raw = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($raw !== '' && filter_var($raw, FILTER_VALIDATE_IP) !== false) {
        return $raw;
    }
    return '0.0.0.0';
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

function admin_demo_enabled(): bool {
    $raw = strtolower(trim((string)env('ADMIN_DEMO_ENABLED', 'true')));
    return !in_array($raw, ['0', 'false', 'off', 'no'], true);
}

function admin_demo_username(): string {
    $raw = trim((string)env('ADMIN_DEMO_USERNAME', 'admin_demo'));
    return $raw !== '' ? $raw : 'admin_demo';
}

function is_admin_demo_username(string $username): bool {
    return admin_demo_enabled() && strtolower(trim($username)) === strtolower(admin_demo_username());
}

function support_email(): string {
    $configured = strtolower(trim((string)env('SUPPORT_EMAIL', '')));
    if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_EMAIL)) {
        return $configured;
    }
    return admin_otp_email();
}

function support_default_body(string $context = 'umum'): string {
    $userInfo = '';
    if (!empty($_SESSION['username'])) {
        $nama = trim((string)($_SESSION['nama_user'] ?? ''));
        $username = trim((string)$_SESSION['username']);
        $userInfo = "Akun: {$nama} (@{$username})\n";
    }

    $intro = match ($context) {
        'login' => "Halo Tim FinanceNote,\n\nSaya mengalami kendala saat login ke akun saya.",
        'forgot' => "Halo Tim FinanceNote,\n\nSaya membutuhkan bantuan pemulihan email/password akun saya.",
        'otp' => "Halo Tim FinanceNote,\n\nSaya mengalami kendala menerima atau memverifikasi kode OTP.",
        default => "Halo Tim FinanceNote,\n\nSaya membutuhkan bantuan terkait aplikasi FinanceNote.",
    };

    return $intro . "\n" . $userInfo . "\nDetail kendala:\n";
}

function support_gmail_url(string $subject = 'Bantuan FinanceNote', string $body = ''): string {
    $params = [
        'view' => 'cm',
        'fs' => '1',
        'to' => support_email(),
        'su' => $subject,
    ];
    if ($body !== '') {
        $params['body'] = $body;
    }
    return 'https://mail.google.com/mail/?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

function support_mailto_url(string $subject = 'Bantuan FinanceNote', string $body = ''): string {
    $params = ['subject' => $subject];
    if ($body !== '') {
        $params['body'] = $body;
    }
    return 'mailto:' . support_email() . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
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

function init_authenticated_session(array $user, string $role): void {
    $safeRole = $role === 'admin' ? 'admin' : 'user';
    $now = time();

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['user_id'] = (int)$user['id_user'];
    $_SESSION['username'] = (string)$user['username'];
    $_SESSION['nama_user'] = (string)$user['nama_user'];
    $_SESSION['foto_profil'] = !empty($user['foto_profil']) ? (string)$user['foto_profil'] : null;
    $_SESSION['role'] = $safeRole;
    $_SESSION['_login_at'] = $now;
    $_SESSION['_last_activity'] = $now;
    $_SESSION['_regenerated_at'] = $now;
    $_SESSION['_ua_hash'] = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
}

function destroy_session_completely(): void {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool)$params['secure'],
                'httponly' => (bool)$params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
    }
}

function enforce_session_security(PDO $pdo, bool $jsonMode = false): ?array {
    if (empty($_SESSION['user_id'])) {
        if ($jsonMode) {
            return null;
        }
        redirect('index.php?page=login');
    }

    require_once APP_PATH . '/models/UserModel.php';
    require_once APP_PATH . '/models/SecurityLogModel.php';

    $failSession = static function (string $message, string $type = 'warning') use ($jsonMode): ?array {
        destroy_session_completely();
        if ($jsonMode) {
            return null;
        }
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        set_flash($message, $type);
        redirect('index.php?page=login');
    };

    $userId = (int)$_SESSION['user_id'];
    $now = time();

    $currentUaHash = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (!empty($_SESSION['_ua_hash']) && !hash_equals((string)$_SESSION['_ua_hash'], $currentUaHash)) {
        SecurityLogModel::log($pdo, $userId, 'session_hijack_detected', 'Perubahan User-Agent terdeteksi, sesi diputus.');
        return $failSession('Sesi tidak valid karena perubahan perangkat/browser. Silakan login kembali.', 'danger');
    }
    if (empty($_SESSION['_ua_hash'])) {
        $_SESSION['_ua_hash'] = $currentUaHash;
    }

    $isAdminSession = (($_SESSION['role'] ?? 'user') === 'admin');
    $idleLimit = $isAdminSession ? 1200 : 3600;       // 20 menit Admin, 60 menit User
    $absoluteLimit = $isAdminSession ? 28800 : 86400; // 8 jam Admin, 24 jam User

    $lastActivity = (int)($_SESSION['_last_activity'] ?? $now);
    if (($now - $lastActivity) > $idleLimit) {
        SecurityLogModel::log($pdo, $userId, 'session_timeout', 'Sesi berakhir karena tidak aktif.');
        return $failSession('Sesi Anda berakhir karena tidak ada aktivitas. Silakan login kembali.', 'warning');
    }

    $loginAt = (int)($_SESSION['_login_at'] ?? $now);
    if (($now - $loginAt) > $absoluteLimit) {
        SecurityLogModel::log($pdo, $userId, 'session_expired', 'Masa aktif maksimum sesi tercapai.');
        return $failSession('Masa sesi login telah berakhir. Silakan login kembali.', 'warning');
    }

    $regeneratedAt = (int)($_SESSION['_regenerated_at'] ?? 0);
    if (session_status() === PHP_SESSION_ACTIVE && ($now - $regeneratedAt) > 900) {
        session_regenerate_id(true);
        $_SESSION['_regenerated_at'] = $now;
    }

    $_SESSION['_last_activity'] = $now;
    if (empty($_SESSION['_login_at'])) {
        $_SESSION['_login_at'] = $now;
    }

    $sessionUser = UserModel::findById($pdo, $userId);
    if (!$sessionUser || (int)($sessionUser['is_active'] ?? 1) === 0) {
        return $failSession('Sesi berakhir atau akun Anda sedang dinonaktifkan oleh Administrator.', 'danger');
    }

    $_SESSION['nama_user'] = $sessionUser['nama_user'];
    $_SESSION['username'] = $sessionUser['username'];
    $_SESSION['foto_profil'] = $sessionUser['foto_profil'] ?: null;
    $_SESSION['role'] = (($sessionUser['role'] ?? 'user') === 'admin') ? 'admin' : 'user';

    return $sessionUser;
}

function validate_password_strength(string $password, bool $isAdmin = false): ?string {
    $minLen = $isAdmin ? 10 : 8;
    $len = strlen($password);

    if ($len < $minLen) {
        return "Password minimal {$minLen} karakter.";
    }
    if ($len > 72) {
        return 'Password maksimal 72 karakter.';
    }

    $commonWeak = [
        'password',
        'password123',
        '12345678',
        '123456789',
        'qwerty123',
        'admin123',
        'admin1234',
        'financenote',
        'financenote123',
        'adminfinance123!',
    ];
    if (in_array(strtolower($password), $commonWeak, true)) {
        return 'Password terlalu umum atau masih menggunakan password default. Gunakan kombinasi yang lebih unik.';
    }

    if (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password wajib mengandung huruf besar, huruf kecil, dan angka.';
    }

    if ($isAdmin && !preg_match('/[^a-zA-Z0-9\s]/', $password)) {
        return 'Password Administrator wajib mengandung minimal 1 simbol (contoh: ! @ # $ % & *).';
    }

    return null;
}

function remove_old_avatar_file(?string $relativePath): void {
    if (!is_string($relativePath) || $relativePath === '') {
        return;
    }
    if (!str_starts_with($relativePath, 'frontend/assets/uploads/avatars/')) {
        return;
    }
    $avatarsRoot = realpath(BASE_PATH . '/frontend/assets/uploads/avatars');
    $fullPath = realpath(BASE_PATH . '/' . $relativePath);
    if ($avatarsRoot === false || $fullPath === false) {
        return;
    }
    $rootPrefix = rtrim($avatarsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (!str_starts_with($fullPath, $rootPrefix)) {
        return;
    }
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function reencode_image_to_file(string $srcPath, string $mime, string $destPath, int $maxDim = 512): bool {
    if (!extension_loaded('gd')) {
        return false;
    }

    $info = @getimagesize($srcPath);
    if ($info === false) {
        return false;
    }
    $srcW = (int)($info[0] ?? 0);
    $srcH = (int)($info[1] ?? 0);
    if ($srcW <= 0 || $srcH <= 0 || $srcW > 4000 || $srcH > 4000) {
        return false;
    }

    $srcImg = match ($mime) {
        'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($srcPath) : false,
        'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($srcPath) : false,
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($srcPath) : false,
        default => false,
    };

    if (!$srcImg) {
        return false;
    }

    $scale = min(1.0, $maxDim / max($srcW, $srcH));
    $dstW = max(1, (int)round($srcW * $scale));
    $dstH = max(1, (int)round($srcH * $scale));

    $dstImg = imagecreatetruecolor($dstW, $dstH);
    if (!$dstImg) {
        imagedestroy($srcImg);
        return false;
    }

    if ($mime === 'image/png' || $mime === 'image/webp') {
        imagealphablending($dstImg, false);
        imagesavealpha($dstImg, true);
        $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
        imagefilledrectangle($dstImg, 0, 0, $dstW, $dstH, $transparent);
    }

    imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

    $saved = match ($mime) {
        'image/jpeg' => function_exists('imagejpeg') ? imagejpeg($dstImg, $destPath, 88) : false,
        'image/png' => function_exists('imagepng') ? imagepng($dstImg, $destPath, 6) : false,
        'image/webp' => function_exists('imagewebp') ? imagewebp($dstImg, $destPath, 85) : false,
        default => false,
    };

    imagedestroy($srcImg);
    imagedestroy($dstImg);

    return $saved && is_file($destPath);
}

function process_and_save_avatar(array $file, string $prefix, int $userId): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'Pilih file foto terlebih dahulu.'];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload foto gagal (maksimal ukuran 2 MB).'];
    }

    $size = (int)($file['size'] ?? 0);
    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($size <= 0 || $size > 2 * 1024 * 1024 || $tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['success' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmpPath);
    $imgInfo = @getimagesize($tmpPath);
    $w = (int)($imgInfo[0] ?? 0);
    $h = (int)($imgInfo[1] ?? 0);

    if (!isset($allowedMime[$mime]) || $imgInfo === false || $w <= 0 || $h <= 0 || $w > 4000 || $h > 4000) {
        return ['success' => false, 'error' => 'Format foto harus JPG, PNG, atau WebP yang valid (maks 4000x4000 piksel).'];
    }

    $uploadDir = BASE_PATH . '/frontend/assets/uploads/avatars';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return ['success' => false, 'error' => 'Gagal menyiapkan folder upload foto.'];
    }

    $safePrefix = preg_replace('/[^a-z0-9_]/i', '_', $prefix) ?: 'avatar';
    $filename = $safePrefix . '_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMime[$mime];
    $destPath = $uploadDir . '/' . $filename;
    $relPath = 'frontend/assets/uploads/avatars/' . $filename;

    $reencoded = reencode_image_to_file($tmpPath, $mime, $destPath, 512);
    if (!$reencoded) {
        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['success' => false, 'error' => 'Gagal menyimpan file foto ke server.'];
        }
    }

    @chmod($destPath, 0644);
    return ['success' => true, 'path' => $relPath];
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
