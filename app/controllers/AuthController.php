<?php
declare(strict_types=1);

require_once APP_PATH . '/helpers/mailer.php';
require_once APP_PATH . '/models/UserModel.php';
require_once APP_PATH . '/models/OtpModel.php';
require_once APP_PATH . '/models/CategoryModel.php';
require_once APP_PATH . '/models/SchemaModel.php';
require_once APP_PATH . '/models/RateLimitModel.php';
require_once APP_PATH . '/models/SecurityLogModel.php';

class AuthController {
    private const DUMMY_BCRYPT_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    private static function otpPurposeLabel(string $purpose): string {
        return match ($purpose) {
            'register' => 'Verifikasi Pendaftaran',
            'reset_password' => 'Reset Password',
            'login' => 'Login Administrator',
            default => 'Verifikasi Akun',
        };
    }

    private static function issueAndSendOtp(PDO $pdo, int $userId, string $email, string $nama, string $purpose): array {
        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiryMinutes = max(1, min(60, (int)env('OTP_EXPIRY_MINUTES', '5')));
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);

        OtpModel::createCode($pdo, $userId, $email, $otpHash, $purpose, $expiryMinutes);

        $mailResult = send_otp_email($email, $nama, $otp, $expiryMinutes, self::otpPurposeLabel($purpose));
        if (!$mailResult['success']) {
            OtpModel::deleteByPurpose($pdo, $userId, $purpose);
        }
        return $mailResult;
    }

    private static function issueDemoOtp(PDO $pdo, int $userId, string $email, string $purpose): array {
        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiryMinutes = max(1, min(60, (int)env('OTP_EXPIRY_MINUTES', '5')));
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);

        OtpModel::createCode($pdo, $userId, $email, $otpHash, $purpose, $expiryMinutes);

        return ['otp' => $otp, 'expiry' => $expiryMinutes];
    }

    public static function login(PDO $pdo): void {
        SchemaModel::ensureSchema($pdo);
        SchemaModel::ensureAdminAccount($pdo);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();

            $ip = client_ip();
            $ipLock = RateLimitModel::check($pdo, 'login_ip', $ip, 600);
            if ($ipLock !== null) {
                set_flash("Terlalu banyak percobaan login dari jaringan Anda. Coba lagi dalam {$ipLock} detik.", 'warning');
                redirect('index.php?page=login');
            }

            $identifier = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if ($identifier === '' || $password === '') {
                set_flash('Username/email dan password wajib diisi.', 'danger');
                redirect('index.php?page=login');
            }

            $accountKey = $ip . '|' . strtolower($identifier);
            $acctLock = RateLimitModel::check($pdo, 'login_account', $accountKey, 300);
            if ($acctLock !== null) {
                set_flash("Terlalu banyak percobaan login gagal. Coba lagi dalam {$acctLock} detik.", 'warning');
                redirect('index.php?page=login');
            }

            $user = UserModel::findByIdentifier($pdo, $identifier);
            $passwordHash = $user ? (string)$user['password'] : self::DUMMY_BCRYPT_HASH;
            $passwordValid = password_verify($password, $passwordHash) && $user !== null;

            if (!$passwordValid) {
                $lockedIp = RateLimitModel::hit($pdo, 'login_ip', $ip, 15, 600, 300);
                $lockedAcct = RateLimitModel::hit($pdo, 'login_account', $accountKey, 5, 300, 120);
                $lockedFor = $lockedAcct ?? $lockedIp;

                $safeId = mb_substr($identifier, 0, 60);
                if ($lockedFor !== null) {
                    SecurityLogModel::log($pdo, $user ? (int)$user['id_user'] : null, 'login_locked', "Login dikunci {$lockedFor}s untuk {$safeId}.");
                    set_flash("Terlalu banyak percobaan login gagal. Akses dikunci sementara selama {$lockedFor} detik.", 'danger');
                } else {
                    SecurityLogModel::log($pdo, $user ? (int)$user['id_user'] : null, 'login_failed', "Percobaan login gagal untuk {$safeId}.");
                    set_flash('Username/email atau password salah.', 'danger');
                }
                redirect('index.php?page=login');
            }

            RateLimitModel::clear($pdo, 'login_account', $accountKey);

            $userId = (int)$user['id_user'];
            $role = (($user['role'] ?? 'user') === 'admin') ? 'admin' : 'user';
            $isActive = (int)($user['is_active'] ?? 1);
            $userEmail = trim((string)($user['email'] ?? ''));

            if ($isActive === 0) {
                SecurityLogModel::log($pdo, $userId, 'login_blocked_inactive', 'Login ditolak karena akun nonaktif.');
                set_flash('Akun Anda sedang dinonaktifkan oleh Administrator.', 'danger');
                redirect('index.php?page=login');
            }

            if (!admin_demo_enabled() && strtolower((string)$user['username']) === strtolower(admin_demo_username())) {
                set_flash('Akun demo Administrator sedang dinonaktifkan.', 'danger');
                redirect('index.php?page=login');
            }

            // Khusus Admin: WAJIB verifikasi OTP pada setiap login.
            if ($role === 'admin') {
                if (is_admin_demo_username((string)$user['username'])) {
                    $demoEmail = 'demo-otp@financenote.local';
                    $demo = self::issueDemoOtp($pdo, $userId, $demoEmail, 'login');
                    SecurityLogModel::log($pdo, $userId, 'admin_demo_otp_issued', 'OTP demo login admin_demo dibuat.');
                    $_SESSION['otp_pending'] = [
                        'user_id' => $userId,
                        'username' => $user['username'],
                        'nama_user' => $user['nama_user'],
                        'foto_profil' => $user['foto_profil'] ?: null,
                        'email' => $demoEmail,
                        'role' => 'admin',
                        'purpose' => 'login',
                        'is_demo_otp' => true,
                        'demo_otp_code' => $demo['otp'],
                        'last_sent' => time(),
                    ];
                    set_flash('Mode Demo Penilaian: masukkan 6 digit kode OTP demo di bawah untuk masuk ke Panel Admin.', 'info');
                    redirect('index.php?page=otp');
                }

                $adminOtpEmail = admin_otp_email();
                $mailResult = self::issueAndSendOtp($pdo, $userId, $adminOtpEmail, (string)$user['nama_user'], 'login');
                if (!$mailResult['success']) {
                    SecurityLogModel::log($pdo, $userId, 'admin_otp_failed', 'Gagal mengirim OTP login Administrator.');
                    set_flash('Gagal mengirim kode OTP login Administrator: ' . $mailResult['error'], 'danger');
                    redirect('index.php?page=login');
                }

                SecurityLogModel::log($pdo, $userId, 'admin_otp_sent', 'OTP 2FA login Administrator dikirim ke email sistem.');
                $_SESSION['otp_pending'] = [
                    'user_id' => $userId,
                    'username' => $user['username'],
                    'nama_user' => $user['nama_user'],
                    'foto_profil' => $user['foto_profil'] ?: null,
                    'email' => $adminOtpEmail,
                    'role' => 'admin',
                    'purpose' => 'login',
                    'last_sent' => time(),
                ];
                set_flash('Verifikasi 2FA: kode OTP login Administrator telah dikirim ke ' . mask_email($adminOtpEmail) . '.', 'info');
                redirect('index.php?page=otp');
            }

            if ((int)$user['is_verified'] === 0 && $userEmail !== '') {
                $mailResult = self::issueAndSendOtp($pdo, $userId, $userEmail, (string)$user['nama_user'], 'register');
                $_SESSION['otp_pending'] = [
                    'user_id' => $userId,
                    'username' => $user['username'],
                    'nama_user' => $user['nama_user'],
                    'email' => $userEmail,
                    'role' => 'user',
                    'purpose' => 'register',
                    'last_sent' => $mailResult['success'] ? time() : 0,
                ];
                if ($mailResult['success']) {
                    set_flash('Akun belum diverifikasi. Kode OTP verifikasi pendaftaran telah dikirim ke email Anda.', 'warning');
                } else {
                    set_flash('Akun belum diverifikasi dan gagal mengirim OTP: ' . $mailResult['error'], 'danger');
                }
                redirect('index.php?page=otp');
            }

            CategoryModel::seedDefaultsIfNeeded($pdo, $userId);
            unset($_SESSION['otp_pending'], $_SESSION['reset_verified']);
            init_authenticated_session($user, 'user');
            $_SESSION['_categories_seeded'] = true;
            redirect('index.php?page=dashboard');
        }

        render_view('auth/login', [
            'page' => 'login',
            'pageTitle' => 'Login - FinanceNote',
            'authHeading' => 'Selamat datang kembali!',
            'authSub' => 'Masuk untuk melihat catatan keuanganmu.',
        ], 'auth');
    }

    public static function register(PDO $pdo): void {
        SchemaModel::ensureSchema($pdo);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $ip = client_ip();
            $regLock = RateLimitModel::check($pdo, 'register_ip', $ip, 900);
            if ($regLock !== null) {
                set_flash("Terlalu banyak percobaan pendaftaran. Coba lagi dalam {$regLock} detik.", 'warning');
                redirect('index.php?page=register');
            }

            $username = trim((string)($_POST['username'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $nama = trim((string)($_POST['nama_user'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if ($username === '' || $nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                mb_strlen($username) > 50 || mb_strlen($email) > 120 || mb_strlen($nama) > 100) {
                set_flash('Lengkapi data dengan benar (email valid, username maks 50 karakter).', 'danger');
                redirect('index.php?page=register');
            }

            $passError = validate_password_strength($password, false);
            if ($passError !== null) {
                set_flash($passError, 'danger');
                redirect('index.php?page=register');
            }

            if (strtolower($username) === 'admin' ||
                strtolower($username) === strtolower(admin_demo_username()) ||
                $email === admin_otp_email()) {
                set_flash('Username atau email tersebut dicadangkan untuk sistem Administrator.', 'danger');
                redirect('index.php?page=register');
            }

            RateLimitModel::hit($pdo, 'register_ip', $ip, 5, 900, 600);

            try {
                $matches = UserModel::findMatchesByUsernameOrEmail($pdo, $username, $email);
                if (count($matches) > 1 || (count($matches) === 1 && (int)$matches[0]['is_verified'] === 1)) {
                    set_flash('Username atau email sudah terdaftar.', 'danger');
                    redirect('index.php?page=register');
                }

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                if (count($matches) === 1) {
                    $userId = (int)$matches[0]['id_user'];
                    UserModel::updateUnverified($pdo, $userId, $username, $email, $nama, $passwordHash);
                } else {
                    $userId = UserModel::createUnverified($pdo, $username, $email, $nama, $passwordHash);
                }

                $mailResult = self::issueAndSendOtp($pdo, $userId, $email, $nama, 'register');
                $_SESSION['otp_pending'] = [
                    'user_id' => $userId,
                    'username' => $username,
                    'nama_user' => $nama,
                    'email' => $email,
                    'role' => 'user',
                    'purpose' => 'register',
                    'last_sent' => $mailResult['success'] ? time() : 0,
                ];

                if ($mailResult['success']) {
                    set_flash('Kode OTP telah dikirim ke email Anda. Silakan cek kotak masuk atau spam.', 'success');
                } else {
                    set_flash('Akun dibuat, namun pengiriman OTP gagal: ' . $mailResult['error'], 'warning');
                }
                redirect('index.php?page=otp');
            } catch (PDOException $e) {
                set_flash('Username atau email sudah digunakan atau data tidak valid.', 'danger');
                redirect('index.php?page=register');
            }
        }

        render_view('auth/register', [
            'page' => 'register',
            'pageTitle' => 'Daftar - FinanceNote',
            'authHeading' => 'Buat akun baru',
            'authSub' => 'Daftar untuk mulai mengelola keuangan.',
        ], 'auth');
    }

    public static function forgotPassword(PDO $pdo): void {
        SchemaModel::ensureSchema($pdo);
        SchemaModel::ensureAdminAccount($pdo);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $ip = client_ip();
            $ipLock = RateLimitModel::check($pdo, 'forgot_ip', $ip, 900);
            if ($ipLock !== null) {
                set_flash("Terlalu banyak permintaan reset password. Coba lagi dalam {$ipLock} detik.", 'warning');
                redirect('index.php?page=forgot_password');
            }

            $identifier = trim((string)($_POST['identifier'] ?? ''));
            if ($identifier === '') {
                set_flash('Masukkan email atau username Anda.', 'danger');
                redirect('index.php?page=forgot_password');
            }

            $acctKey = $ip . '|' . strtolower($identifier);
            $acctLock = RateLimitModel::check($pdo, 'forgot_account', $acctKey, 600);
            if ($acctLock !== null) {
                set_flash("Harap tunggu {$acctLock} detik sebelum meminta kode OTP reset password lagi.", 'warning');
                redirect('index.php?page=forgot_password');
            }

            RateLimitModel::hit($pdo, 'forgot_ip', $ip, 8, 900, 600);
            RateLimitModel::hit($pdo, 'forgot_account', $acctKey, 3, 600, 300);

            $genericMsg = 'Permintaan reset diproses. Jika akun terdaftar dan memiliki email aktif, kode OTP telah dikirim ke email tersebut.';
            $user = UserModel::findByIdentifier($pdo, $identifier);
            if (!$user) {
                SecurityLogModel::log($pdo, null, 'password_reset_unknown', 'Permintaan reset untuk akun tidak dikenal.');
                set_flash($genericMsg, 'info');
                redirect('index.php?page=forgot_password');
            }

            $role = (($user['role'] ?? 'user') === 'admin') ? 'admin' : 'user';
            if (strtolower((string)$user['username']) === strtolower(admin_demo_username())) {
                set_flash($genericMsg, 'info');
                redirect('index.php?page=forgot_password');
            }
            if ($role === 'user' && (int)($user['is_active'] ?? 1) === 0) {
                SecurityLogModel::log($pdo, (int)$user['id_user'], 'password_reset_blocked', 'Permintaan reset ditolak karena akun nonaktif.');
                set_flash($genericMsg, 'info');
                redirect('index.php?page=forgot_password');
            }

            $userEmail = $role === 'admin' ? admin_otp_email() : trim((string)($user['email'] ?? ''));
            if ($userEmail === '') {
                set_flash($genericMsg, 'info');
                redirect('index.php?page=forgot_password');
            }

            $userId = (int)$user['id_user'];
            $mailResult = self::issueAndSendOtp($pdo, $userId, $userEmail, (string)$user['nama_user'], 'reset_password');

            $_SESSION['otp_pending'] = [
                'user_id' => $userId,
                'username' => $user['username'],
                'nama_user' => $user['nama_user'],
                'email' => $userEmail,
                'role' => $role,
                'purpose' => 'reset_password',
                'last_sent' => $mailResult['success'] ? time() : 0,
            ];

            if ($mailResult['success']) {
                SecurityLogModel::log($pdo, $userId, 'password_reset_requested', 'OTP reset password dikirim.');
                set_flash($genericMsg, 'success');
            } else {
                set_flash('Gagal mengirim kode OTP: ' . $mailResult['error'], 'danger');
            }
            redirect('index.php?page=otp');
        }

        render_view('auth/forgot_password', [
            'page' => 'forgot_password',
            'pageTitle' => 'Lupa Password - FinanceNote',
            'authHeading' => 'Lupa password',
            'authSub' => 'Masukkan email atau username akunmu untuk menerima kode OTP reset password.',
        ], 'auth');
    }

    public static function otp(PDO $pdo): void {
        SchemaModel::ensureSchema($pdo);

        if (empty($_SESSION['otp_pending']) || trim((string)($_SESSION['otp_pending']['email'] ?? '')) === '') {
            unset($_SESSION['otp_pending']);
            redirect('index.php?page=login');
        }

        $pending = $_SESSION['otp_pending'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = (string)($_POST['action'] ?? 'verify');
            $userId = (int)$pending['user_id'];
            $purpose = (string)$pending['purpose'];

            if ($action === 'cancel') {
                unset($_SESSION['otp_pending']);
                redirect($purpose === 'reset_password' ? 'index.php?page=forgot_password' : 'index.php?page=login');
            }

            if ($action === 'resend') {
                if (!empty($pending['is_demo_otp']) && is_admin_demo_username((string)($pending['username'] ?? ''))) {
                    $elapsed = time() - (int)($pending['last_sent'] ?? 0);
                    if ($elapsed < 10) {
                        $wait = 10 - $elapsed;
                        set_flash("Tunggu {$wait} detik sebelum membuat kode OTP demo baru.", 'warning');
                        redirect('index.php?page=otp');
                    }
                    $demo = self::issueDemoOtp($pdo, $userId, 'demo-otp@financenote.local', 'login');
                    $_SESSION['otp_pending']['demo_otp_code'] = $demo['otp'];
                    $_SESSION['otp_pending']['last_sent'] = time();
                    set_flash('Kode OTP demo baru telah dibuat.', 'success');
                    redirect('index.php?page=otp');
                }

                $emailTarget = ($purpose === 'login' && ($pending['role'] ?? 'user') === 'admin')
                    ? admin_otp_email()
                    : trim((string)$pending['email']);
                $elapsed = time() - (int)($pending['last_sent'] ?? 0);
                if ($elapsed < 60) {
                    $wait = 60 - $elapsed;
                    set_flash("Tunggu {$wait} detik sebelum mengirim ulang OTP.", 'warning');
                    redirect('index.php?page=otp');
                }

                $mailResult = self::issueAndSendOtp($pdo, $userId, $emailTarget, (string)$pending['nama_user'], $purpose);
                if ($mailResult['success']) {
                    $_SESSION['otp_pending']['last_sent'] = time();
                    set_flash('Kode OTP baru telah dikirim ke email Anda.', 'success');
                } else {
                    set_flash('Gagal mengirim ulang OTP: ' . $mailResult['error'], 'danger');
                }
                redirect('index.php?page=otp');
            }

            if ($action === 'verify') {
                $otpRateKey = client_ip() . '|' . $userId . '|' . $purpose;
                $otpLock = RateLimitModel::check($pdo, 'otp_verify', $otpRateKey, 900);
                if ($otpLock !== null) {
                    set_flash("Terlalu banyak percobaan OTP gagal. Coba lagi dalam {$otpLock} detik.", 'warning');
                    redirect('index.php?page=otp');
                }

                $otpInput = trim((string)($_POST['otp_code'] ?? ''));
                if (!preg_match('/^\d{6}$/', $otpInput)) {
                    set_flash('Kode OTP harus berupa 6 digit angka.', 'danger');
                    redirect('index.php?page=otp');
                }

                $row = OtpModel::getLatest($pdo, $userId, $purpose);
                if (!$row) {
                    set_flash('Kode OTP tidak ditemukan. Silakan kirim ulang kode.', 'danger');
                    redirect('index.php?page=otp');
                }
                if ((int)$row['masih_berlaku'] !== 1) {
                    set_flash('Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode.', 'warning');
                    redirect('index.php?page=otp');
                }
                if ((int)$row['percobaan'] >= 5) {
                    set_flash('Terlalu banyak percobaan salah. Silakan kirim ulang kode OTP baru.', 'danger');
                    redirect('index.php?page=otp');
                }

                if (!password_verify($otpInput, $row['otp_hash'])) {
                    OtpModel::incrementAttempts($pdo, (int)$row['id_otp']);
                    RateLimitModel::hit($pdo, 'otp_verify', $otpRateKey, 8, 900, 300);
                    $sisa = 5 - ((int)$row['percobaan'] + 1);
                    set_flash(
                        $sisa > 0
                            ? "Kode OTP salah. Sisa percobaan: {$sisa}."
                            : 'Batas percobaan habis. Silakan kirim ulang kode OTP baru.',
                        'danger'
                    );
                    redirect('index.php?page=otp');
                }

                RateLimitModel::clear($pdo, 'otp_verify', $otpRateKey);

                if ($purpose === 'reset_password') {
                    OtpModel::deleteByPurpose($pdo, $userId, 'reset_password');
                    unset($_SESSION['otp_pending']);
                    $_SESSION['reset_verified'] = [
                        'user_id' => $userId,
                        'username' => $pending['username'],
                        'email' => $pending['email'],
                        'role' => ($pending['role'] ?? 'user') === 'admin' ? 'admin' : 'user',
                        'expires_at' => time() + 600,
                    ];
                    set_flash('Kode OTP terverifikasi. Silakan buat password baru.', 'success');
                    redirect('index.php?page=reset_password');
                }

                if ($purpose === 'login' && ($pending['role'] ?? 'user') === 'admin') {
                    $adminUser = UserModel::findById($pdo, $userId);
                    if (!$adminUser || ($adminUser['role'] ?? 'user') !== 'admin' || (int)($adminUser['is_active'] ?? 1) === 0) {
                        unset($_SESSION['otp_pending']);
                        set_flash('Sesi login Administrator tidak valid.', 'danger');
                        redirect('index.php?page=login');
                    }

                    OtpModel::deleteByPurpose($pdo, $userId, 'login');
                    unset($_SESSION['otp_pending'], $_SESSION['reset_verified']);
                    init_authenticated_session($adminUser, 'admin');
                    SecurityLogModel::log($pdo, $userId, 'admin_login_success', 'Login Administrator berhasil (2FA OTP terverifikasi).');
                    redirect('index.php?page=admin_users');
                }

                UserModel::markVerified($pdo, $userId);
                OtpModel::deleteAllForUser($pdo, $userId);
                CategoryModel::seedDefaultsIfNeeded($pdo, $userId);

                unset($_SESSION['otp_pending']);
                init_authenticated_session([
                    'id_user' => $userId,
                    'username' => $pending['username'],
                    'nama_user' => $pending['nama_user'],
                    'foto_profil' => null,
                ], 'user');
                $_SESSION['_categories_seeded'] = true;
                redirect('index.php?page=dashboard');
            }
        }

        $purpose = (string)($pending['purpose'] ?? 'register');
        if ($purpose === 'reset_password') {
            $authHeading = 'Verifikasi OTP reset password';
        } elseif ($purpose === 'login') {
            $authHeading = 'Verifikasi OTP Administrator';
        } else {
            $authHeading = 'Verifikasi kode OTP';
        }

        $authSub = !empty($pending['is_demo_otp'])
            ? 'Mode Demo Penilaian: masukkan 6 digit kode OTP di bawah untuk menyelesaikan verifikasi 2FA Administrator.'
            : 'Masukkan 6 digit kode OTP yang dikirim ke ' . mask_email((string)($pending['email'] ?? '')) . '.';

        render_view('auth/otp', [
            'page' => 'otp',
            'pageTitle' => 'Verifikasi OTP - FinanceNote',
            'authHeading' => $authHeading,
            'authSub' => $authSub,
            'pending' => $pending,
        ], 'auth');
    }

    public static function resetPassword(PDO $pdo): void {
        SchemaModel::ensureSchema($pdo);

        if (empty($_SESSION['reset_verified']) || time() > (int)($_SESSION['reset_verified']['expires_at'] ?? 0)) {
            unset($_SESSION['reset_verified']);
            set_flash('Sesi reset password telah berakhir. Silakan minta kode OTP baru.', 'warning');
            redirect('index.php?page=forgot_password');
        }

        $resetSession = $_SESSION['reset_verified'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            if (($_POST['action'] ?? '') === 'cancel_reset') {
                unset($_SESSION['reset_verified']);
                redirect('index.php?page=login');
            }

            $newPass = (string)($_POST['password'] ?? '');
            $confirmPass = (string)($_POST['password_confirm'] ?? '');
            $isAdminReset = (($resetSession['role'] ?? 'user') === 'admin');

            $passError = validate_password_strength($newPass, $isAdminReset);
            if ($passError !== null) {
                set_flash($passError, 'danger');
                redirect('index.php?page=reset_password');
            }
            if ($newPass !== $confirmPass) {
                set_flash('Konfirmasi password baru tidak cocok.', 'danger');
                redirect('index.php?page=reset_password');
            }

            $userId = (int)$resetSession['user_id'];
            UserModel::updatePassword($pdo, $userId, password_hash($newPass, PASSWORD_DEFAULT), true);
            OtpModel::deleteAllForUser($pdo, $userId);
            RateLimitModel::clear($pdo, 'login_account', client_ip() . '|' . strtolower((string)($resetSession['username'] ?? '')));
            if (!empty($resetSession['email'])) {
                RateLimitModel::clear($pdo, 'login_account', client_ip() . '|' . strtolower((string)$resetSession['email']));
            }
            SecurityLogModel::log($pdo, $userId, 'password_reset', 'Password berhasil direset melalui OTP email.');

            unset($_SESSION['reset_verified'], $_SESSION['otp_pending']);
            set_flash('Password berhasil direset. Silakan login dengan password baru Anda.', 'success');
            redirect('index.php?page=login');
        }

        render_view('auth/reset_password', [
            'page' => 'reset_password',
            'pageTitle' => 'Reset Password - FinanceNote',
            'authHeading' => 'Buat password baru',
            'authSub' => 'Masukkan password baru untuk akun ' . (string)($resetSession['username'] ?? '') . '.',
            'resetSession' => $resetSession,
        ], 'auth');
    }

    public static function logout(PDO $pdo): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $fallback = isset($_SESSION['user_id'])
                ? (is_admin() ? 'admin_users' : 'dashboard')
                : 'login';
            redirect('index.php?page=' . $fallback);
        }

        verify_csrf();
        if (!empty($_SESSION['user_id']) && is_admin()) {
            SecurityLogModel::log($pdo, (int)$_SESSION['user_id'], 'admin_logout', 'Administrator keluar dari panel admin.');
        }
        destroy_session_completely();
        redirect('index.php?page=login');
    }
}
