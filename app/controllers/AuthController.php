<?php
declare(strict_types=1);

require_once APP_PATH . '/helpers/mailer.php';
require_once APP_PATH . '/models/UserModel.php';
require_once APP_PATH . '/models/OtpModel.php';
require_once APP_PATH . '/models/CategoryModel.php';
require_once APP_PATH . '/models/SchemaModel.php';

class AuthController {
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOGIN_WINDOW_SECONDS = 300;
    private const LOGIN_LOCK_SECONDS = 60;

    private static function checkLoginThrottle(): ?int {
        $state = $_SESSION['_login_throttle'] ?? ['count' => 0, 'first_at' => 0, 'locked_until' => 0];
        $now = time();
        if (($state['locked_until'] ?? 0) > $now) {
            return (int)$state['locked_until'] - $now;
        }
        if (($state['first_at'] ?? 0) > 0 && ($now - (int)$state['first_at']) > self::LOGIN_WINDOW_SECONDS) {
            unset($_SESSION['_login_throttle']);
        }
        return null;
    }

    private static function recordFailedLogin(): ?int {
        $now = time();
        $state = $_SESSION['_login_throttle'] ?? ['count' => 0, 'first_at' => $now, 'locked_until' => 0];
        if (($state['first_at'] ?? 0) === 0 || ($now - (int)$state['first_at']) > self::LOGIN_WINDOW_SECONDS) {
            $state = ['count' => 0, 'first_at' => $now, 'locked_until' => 0];
        }
        $state['count'] = (int)$state['count'] + 1;
        $lockedFor = null;
        if ($state['count'] >= self::MAX_LOGIN_ATTEMPTS) {
            $state['locked_until'] = $now + self::LOGIN_LOCK_SECONDS;
            $lockedFor = self::LOGIN_LOCK_SECONDS;
        }
        $_SESSION['_login_throttle'] = $state;
        return $lockedFor;
    }

    private static function clearLoginThrottle(): void {
        unset($_SESSION['_login_throttle']);
    }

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

    public static function login(PDO $pdo): void {
        SchemaModel::ensureSchema($pdo);
        SchemaModel::ensureAdminAccount($pdo);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();

            $waitSeconds = self::checkLoginThrottle();
            if ($waitSeconds !== null) {
                set_flash("Terlalu banyak percobaan login gagal. Coba lagi dalam {$waitSeconds} detik.", 'warning');
                redirect('index.php?page=login');
            }

            $identifier = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if ($identifier === '' || $password === '') {
                set_flash('Username/email dan password wajib diisi.', 'danger');
                redirect('index.php?page=login');
            }

            $user = UserModel::findByIdentifier($pdo, $identifier);
            if (!$user || !password_verify($password, $user['password'])) {
                $lockedFor = self::recordFailedLogin();
                if ($lockedFor !== null) {
                    set_flash("Terlalu banyak percobaan login gagal. Akun dikunci sementara selama {$lockedFor} detik.", 'danger');
                } else {
                    set_flash('Username/email atau password salah.', 'danger');
                }
                redirect('index.php?page=login');
            }

            self::clearLoginThrottle();

            $userId = (int)$user['id_user'];
            $role = (($user['role'] ?? 'user') === 'admin') ? 'admin' : 'user';
            $isActive = (int)($user['is_active'] ?? 1);
            $userEmail = trim((string)($user['email'] ?? ''));

            if ($isActive === 0) {
                set_flash('Akun Anda sedang dinonaktifkan oleh Administrator.', 'danger');
                redirect('index.php?page=login');
            }

            // Khusus Admin: WAJIB verifikasi OTP pada setiap login ke email sistem admin.
            if ($role === 'admin') {
                $adminOtpEmail = admin_otp_email();
                $mailResult = self::issueAndSendOtp($pdo, $userId, $adminOtpEmail, (string)$user['nama_user'], 'login');
                if (!$mailResult['success']) {
                    set_flash('Gagal mengirim kode OTP login Administrator: ' . $mailResult['error'], 'danger');
                    redirect('index.php?page=login');
                }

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
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_user'] = $user['nama_user'];
            $_SESSION['foto_profil'] = $user['foto_profil'] ?: null;
            $_SESSION['role'] = 'user';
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
            $username = trim((string)($_POST['username'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $nama = trim((string)($_POST['nama_user'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if ($username === '' || $nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                mb_strlen($username) > 50 || mb_strlen($email) > 120 || mb_strlen($nama) > 100 || strlen($password) < 8) {
                set_flash('Lengkapi data dengan benar (email valid, password min 8 karakter).', 'danger');
                redirect('index.php?page=register');
            }

            if (strtolower($username) === 'admin' || $email === admin_otp_email()) {
                set_flash('Username atau email tersebut dicadangkan untuk sistem Administrator.', 'danger');
                redirect('index.php?page=register');
            }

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
            $identifier = trim((string)($_POST['identifier'] ?? ''));

            if ($identifier === '') {
                set_flash('Masukkan email atau username Anda.', 'danger');
                redirect('index.php?page=forgot_password');
            }

            $user = UserModel::findByIdentifier($pdo, $identifier);
            if (!$user) {
                set_flash('Akun dengan email atau username tersebut tidak ditemukan.', 'danger');
                redirect('index.php?page=forgot_password');
            }

            $role = (($user['role'] ?? 'user') === 'admin') ? 'admin' : 'user';
            if ($role === 'user' && (int)($user['is_active'] ?? 1) === 0) {
                set_flash('Akun Anda sedang dinonaktifkan. Hubungi Administrator untuk mengaktifkan kembali.', 'danger');
                redirect('index.php?page=forgot_password');
            }

            $userEmail = $role === 'admin' ? admin_otp_email() : trim((string)($user['email'] ?? ''));
            if ($userEmail === '') {
                set_flash('Akun tersebut belum memiliki email terdaftar untuk menerima OTP. Hubungi Administrator untuk bantuan pemulihan email.', 'danger');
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
                set_flash('Kode OTP reset password telah dikirim ke email Anda.', 'success');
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
                    $sisa = 5 - ((int)$row['percobaan'] + 1);
                    set_flash(
                        $sisa > 0
                            ? "Kode OTP salah. Sisa percobaan: {$sisa}."
                            : 'Batas percobaan habis. Silakan kirim ulang kode OTP baru.',
                        'danger'
                    );
                    redirect('index.php?page=otp');
                }

                if ($purpose === 'reset_password') {
                    OtpModel::deleteByPurpose($pdo, $userId, 'reset_password');
                    unset($_SESSION['otp_pending']);
                    $_SESSION['reset_verified'] = [
                        'user_id' => $userId,
                        'username' => $pending['username'],
                        'email' => $pending['email'],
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
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['username'] = $adminUser['username'];
                    $_SESSION['nama_user'] = $adminUser['nama_user'];
                    $_SESSION['foto_profil'] = $adminUser['foto_profil'] ?: null;
                    $_SESSION['role'] = 'admin';
                    redirect('index.php?page=admin_users');
                }

                UserModel::markVerified($pdo, $userId);
                OtpModel::deleteAllForUser($pdo, $userId);
                CategoryModel::seedDefaultsIfNeeded($pdo, $userId);

                unset($_SESSION['otp_pending']);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $userId;
                $_SESSION['username'] = $pending['username'];
                $_SESSION['nama_user'] = $pending['nama_user'];
                $_SESSION['foto_profil'] = null;
                $_SESSION['role'] = 'user';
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

        render_view('auth/otp', [
            'page' => 'otp',
            'pageTitle' => 'Verifikasi OTP - FinanceNote',
            'authHeading' => $authHeading,
            'authSub' => 'Masukkan 6 digit kode OTP yang dikirim ke ' . mask_email((string)($pending['email'] ?? '')) . '.',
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

            if (strlen($newPass) < 8) {
                set_flash('Password baru minimal 8 karakter.', 'danger');
                redirect('index.php?page=reset_password');
            }
            if ($newPass !== $confirmPass) {
                set_flash('Konfirmasi password baru tidak cocok.', 'danger');
                redirect('index.php?page=reset_password');
            }

            $userId = (int)$resetSession['user_id'];
            UserModel::updatePassword($pdo, $userId, password_hash($newPass, PASSWORD_DEFAULT), true);
            OtpModel::deleteAllForUser($pdo, $userId);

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

    public static function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        redirect('index.php?page=login');
    }
}
