<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../mailer.php';

function ensure_otp_schema(PDO $pdo): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS otp_codes (
            id_otp INT AUTO_INCREMENT PRIMARY KEY,
            id_user INT NOT NULL,
            email_tujuan VARCHAR(120) NOT NULL,
            otp_hash VARCHAR(255) NOT NULL,
            tujuan ENUM('register','reset_password','login','bind_email') NOT NULL,
            percobaan TINYINT UNSIGNED NOT NULL DEFAULT 0,
            expired_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_otp_pengguna FOREIGN KEY (id_user)
                REFERENCES pengguna(id_user) ON DELETE CASCADE,
            INDEX idx_otp_user_tujuan (id_user, tujuan)
        ) ENGINE=InnoDB"
    );

    $colEmail = $pdo->query("SHOW COLUMNS FROM pengguna LIKE 'email'")->fetch();
    if (!$colEmail) {
        $pdo->exec("ALTER TABLE pengguna ADD COLUMN email VARCHAR(120) NULL UNIQUE AFTER username");
    }

    $colVerified = $pdo->query("SHOW COLUMNS FROM pengguna LIKE 'is_verified'")->fetch();
    if (!$colVerified) {
        $pdo->exec("ALTER TABLE pengguna ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 1 AFTER password");
    }

    $colTujuan = $pdo->query("SHOW COLUMNS FROM otp_codes LIKE 'tujuan'")->fetch();
    if ($colTujuan && stripos((string)($colTujuan['Type'] ?? ''), 'reset_password') === false) {
        $pdo->exec("ALTER TABLE otp_codes MODIFY COLUMN tujuan ENUM('register','reset_password','login','bind_email') NOT NULL");
    }
}

function otp_purpose_label(string $purpose): string {
    return match ($purpose) {
        'register' => 'Verifikasi Pendaftaran',
        'reset_password' => 'Reset Password',
        default => 'Verifikasi Akun',
    };
}

function issue_and_send_otp(PDO $pdo, int $userId, string $email, string $nama, string $purpose): array {
    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiryMinutes = max(1, min(60, (int)env('OTP_EXPIRY_MINUTES', '5')));
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);

    $del = $pdo->prepare('DELETE FROM otp_codes WHERE id_user = ? AND tujuan = ?');
    $del->execute([$userId, $purpose]);

    $ins = $pdo->prepare(
        "INSERT INTO otp_codes (id_user, email_tujuan, otp_hash, tujuan, expired_at)
         VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL {$expiryMinutes} MINUTE))"
    );
    $ins->execute([$userId, $email, $otpHash, $purpose]);

    $mailResult = send_otp_email($email, $nama, $otp, $expiryMinutes, otp_purpose_label($purpose));
    if (!$mailResult['success']) {
        $delFail = $pdo->prepare('DELETE FROM otp_codes WHERE id_user = ? AND tujuan = ?');
        $delFail->execute([$userId, $purpose]);
    }

    return $mailResult;
}

$page = $_GET['page'] ?? 'login';

if (in_array($page, ['login', 'register', 'otp', 'forgot_password', 'reset_password'], true)) {
    ensure_otp_schema($pdo);
    ensure_profile_schema($pdo);
}

if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $nama = trim($_POST['nama_user'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        mb_strlen($username) > 50 || mb_strlen($email) > 120 || mb_strlen($nama) > 100 || strlen($password) < 8) {
        $_SESSION['flash'] = 'Lengkapi data dengan benar (email valid, password min 8 karakter).';
        redirect('index.php?page=register');
    }

    try {
        $stmt = $pdo->prepare('SELECT id_user, is_verified FROM pengguna WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        $matches = $stmt->fetchAll();

        if (count($matches) > 1 || (count($matches) === 1 && (int)$matches[0]['is_verified'] === 1)) {
            $_SESSION['flash'] = 'Username atau email sudah terdaftar.';
            redirect('index.php?page=register');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if (count($matches) === 1) {
            $userId = (int)$matches[0]['id_user'];
            $upd = $pdo->prepare('UPDATE pengguna SET username = ?, email = ?, nama_user = ?, password = ? WHERE id_user = ?');
            $upd->execute([$username, $email, $nama, $passwordHash, $userId]);
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO pengguna (username, email, nama_user, password, is_verified) VALUES (?, ?, ?, ?, 0)'
            );
            $ins->execute([$username, $email, $nama, $passwordHash]);
            $userId = (int)$pdo->lastInsertId();
        }

        $mailResult = issue_and_send_otp($pdo, $userId, $email, $nama, 'register');
        $_SESSION['otp_pending'] = [
            'user_id' => $userId,
            'username' => $username,
            'nama_user' => $nama,
            'email' => $email,
            'purpose' => 'register',
            'last_sent' => $mailResult['success'] ? time() : 0,
        ];

        $_SESSION['flash'] = $mailResult['success']
            ? 'Kode OTP telah dikirim ke email Anda. Silakan cek kotak masuk atau spam.'
            : 'Akun dibuat, namun pengiriman OTP gagal: ' . $mailResult['error'];
        redirect('index.php?page=otp');
    } catch (PDOException $e) {
        $_SESSION['flash'] = 'Username atau email sudah digunakan atau data tidak valid.';
        redirect('index.php?page=register');
    }
}

if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identifier = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $_SESSION['flash'] = 'Username/email dan password wajib diisi.';
        redirect('index.php?page=login');
    }

    $stmt = $pdo->prepare(
        'SELECT id_user, nama_user, username, email, foto_profil, password, is_verified
         FROM pengguna
         WHERE username = ? OR email = ?
         LIMIT 1'
    );
    $stmt->execute([$identifier, strtolower($identifier)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        $_SESSION['flash'] = 'Username/email atau password salah.';
        redirect('index.php?page=login');
    }

    $userId = (int)$user['id_user'];
    $userEmail = trim((string)($user['email'] ?? ''));

    if ((int)$user['is_verified'] === 0 && $userEmail !== '') {
        $mailResult = issue_and_send_otp($pdo, $userId, $userEmail, $user['nama_user'], 'register');
        $_SESSION['otp_pending'] = [
            'user_id' => $userId,
            'username' => $user['username'],
            'nama_user' => $user['nama_user'],
            'email' => $userEmail,
            'purpose' => 'register',
            'last_sent' => $mailResult['success'] ? time() : 0,
        ];
        $_SESSION['flash'] = $mailResult['success']
            ? 'Akun belum diverifikasi. Kode OTP verifikasi pendaftaran telah dikirim ke email Anda.'
            : 'Akun belum diverifikasi dan gagal mengirim OTP: ' . $mailResult['error'];
        redirect('index.php?page=otp');
    }

    seed_default_categories($pdo, $userId);
    unset($_SESSION['otp_pending'], $_SESSION['reset_verified']);
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $user['username'];
    $_SESSION['nama_user'] = $user['nama_user'];
    $_SESSION['foto_profil'] = $user['foto_profil'] ?: null;
    $_SESSION['_categories_seeded'] = true;
    redirect('index.php?page=dashboard');
}

if ($page === 'forgot_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identifier = trim($_POST['identifier'] ?? '');

    if ($identifier === '') {
        $_SESSION['flash'] = 'Masukkan email atau username Anda.';
        redirect('index.php?page=forgot_password');
    }

    $stmt = $pdo->prepare(
        'SELECT id_user, nama_user, username, email
         FROM pengguna
         WHERE email = ? OR username = ?
         LIMIT 1'
    );
    $stmt->execute([strtolower($identifier), $identifier]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION['flash'] = 'Akun dengan email atau username tersebut tidak ditemukan.';
        redirect('index.php?page=forgot_password');
    }

    $userEmail = trim((string)($user['email'] ?? ''));
    if ($userEmail === '') {
        $_SESSION['flash'] = 'Akun tersebut belum memiliki email terdaftar untuk menerima OTP.';
        redirect('index.php?page=forgot_password');
    }

    $userId = (int)$user['id_user'];
    $mailResult = issue_and_send_otp($pdo, $userId, $userEmail, $user['nama_user'], 'reset_password');

    $_SESSION['otp_pending'] = [
        'user_id' => $userId,
        'username' => $user['username'],
        'nama_user' => $user['nama_user'],
        'email' => $userEmail,
        'purpose' => 'reset_password',
        'last_sent' => $mailResult['success'] ? time() : 0,
    ];

    $_SESSION['flash'] = $mailResult['success']
        ? 'Kode OTP reset password telah dikirim ke email Anda.'
        : 'Gagal mengirim kode OTP: ' . $mailResult['error'];
    redirect('index.php?page=otp');
}

if ($page === 'otp') {
    if (empty($_SESSION['otp_pending']) || trim((string)($_SESSION['otp_pending']['email'] ?? '')) === '') {
        unset($_SESSION['otp_pending']);
        redirect('index.php?page=login');
    }

    $pending = $_SESSION['otp_pending'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $action = $_POST['action'] ?? 'verify';
        $userId = (int)$pending['user_id'];
        $purpose = (string)$pending['purpose'];

        if ($action === 'cancel') {
            unset($_SESSION['otp_pending']);
            redirect($purpose === 'reset_password' ? 'index.php?page=forgot_password' : 'index.php?page=login');
        }

        if ($action === 'resend') {
            $emailTarget = trim((string)$pending['email']);
            $elapsed = time() - (int)($pending['last_sent'] ?? 0);
            if ($elapsed < 60) {
                $wait = 60 - $elapsed;
                $_SESSION['flash'] = "Tunggu {$wait} detik sebelum mengirim ulang OTP.";
                redirect('index.php?page=otp');
            }

            $mailResult = issue_and_send_otp($pdo, $userId, $emailTarget, (string)$pending['nama_user'], $purpose);
            if ($mailResult['success']) {
                $_SESSION['otp_pending']['last_sent'] = time();
                $_SESSION['flash'] = 'Kode OTP baru telah dikirim ke email Anda.';
            } else {
                $_SESSION['flash'] = 'Gagal mengirim ulang OTP: ' . $mailResult['error'];
            }
            redirect('index.php?page=otp');
        }

        if ($action === 'verify') {
            $otpInput = trim($_POST['otp_code'] ?? '');
            if (!preg_match('/^\d{6}$/', $otpInput)) {
                $_SESSION['flash'] = 'Kode OTP harus berupa 6 digit angka.';
                redirect('index.php?page=otp');
            }

            $stmt = $pdo->prepare(
                'SELECT id_otp, email_tujuan, otp_hash, percobaan, (expired_at >= NOW()) AS masih_berlaku
                 FROM otp_codes
                 WHERE id_user = ? AND tujuan = ?
                 ORDER BY id_otp DESC
                 LIMIT 1'
            );
            $stmt->execute([$userId, $purpose]);
            $row = $stmt->fetch();

            if (!$row) {
                $_SESSION['flash'] = 'Kode OTP tidak ditemukan. Silakan kirim ulang kode.';
                redirect('index.php?page=otp');
            }

            if ((int)$row['masih_berlaku'] !== 1) {
                $_SESSION['flash'] = 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode.';
                redirect('index.php?page=otp');
            }

            if ((int)$row['percobaan'] >= 5) {
                $_SESSION['flash'] = 'Terlalu banyak percobaan salah. Silakan kirim ulang kode OTP baru.';
                redirect('index.php?page=otp');
            }

            if (!password_verify($otpInput, $row['otp_hash'])) {
                $updTry = $pdo->prepare('UPDATE otp_codes SET percobaan = percobaan + 1 WHERE id_otp = ?');
                $updTry->execute([(int)$row['id_otp']]);
                $sisa = 5 - ((int)$row['percobaan'] + 1);
                $_SESSION['flash'] = $sisa > 0
                    ? "Kode OTP salah. Sisa percobaan: {$sisa}."
                    : 'Batas percobaan habis. Silakan kirim ulang kode OTP baru.';
                redirect('index.php?page=otp');
            }

            if ($purpose === 'reset_password') {
                $clearResetOtp = $pdo->prepare('DELETE FROM otp_codes WHERE id_user = ? AND tujuan = ?');
                $clearResetOtp->execute([$userId, 'reset_password']);
                unset($_SESSION['otp_pending']);

                $_SESSION['reset_verified'] = [
                    'user_id' => $userId,
                    'username' => $pending['username'],
                    'email' => $pending['email'],
                    'expires_at' => time() + 600,
                ];
                $_SESSION['flash'] = 'Kode OTP terverifikasi. Silakan buat password baru.';
                redirect('index.php?page=reset_password');
            }

            $updUser = $pdo->prepare('UPDATE pengguna SET is_verified = 1 WHERE id_user = ?');
            $updUser->execute([$userId]);

            $clearOtp = $pdo->prepare('DELETE FROM otp_codes WHERE id_user = ?');
            $clearOtp->execute([$userId]);

            seed_default_categories($pdo, $userId);
            unset($_SESSION['otp_pending']);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            $_SESSION['username'] = $pending['username'];
            $_SESSION['nama_user'] = $pending['nama_user'];
            $_SESSION['foto_profil'] = null;
            $_SESSION['_categories_seeded'] = true;
            redirect('index.php?page=dashboard');
        }
    }
}

if ($page === 'reset_password') {
    if (empty($_SESSION['reset_verified']) || time() > (int)($_SESSION['reset_verified']['expires_at'] ?? 0)) {
        unset($_SESSION['reset_verified']);
        $_SESSION['flash'] = 'Sesi reset password telah berakhir. Silakan minta kode OTP baru.';
        redirect('index.php?page=forgot_password');
    }

    $resetSession = $_SESSION['reset_verified'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        if (($_POST['action'] ?? '') === 'cancel_reset') {
            unset($_SESSION['reset_verified']);
            redirect('index.php?page=login');
        }

        $newPass = $_POST['password'] ?? '';
        $confirmPass = $_POST['password_confirm'] ?? '';

        if (strlen($newPass) < 8) {
            $_SESSION['flash'] = 'Password baru minimal 8 karakter.';
            redirect('index.php?page=reset_password');
        }

        if ($newPass !== $confirmPass) {
            $_SESSION['flash'] = 'Konfirmasi password baru tidak cocok.';
            redirect('index.php?page=reset_password');
        }

        $userId = (int)$resetSession['user_id'];
        $upd = $pdo->prepare('UPDATE pengguna SET password = ?, is_verified = 1 WHERE id_user = ?');
        $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), $userId]);

        $clearOtp = $pdo->prepare('DELETE FROM otp_codes WHERE id_user = ?');
        $clearOtp->execute([$userId]);

        unset($_SESSION['reset_verified'], $_SESSION['otp_pending']);
        $_SESSION['flash'] = 'Password berhasil direset. Silakan login dengan password baru Anda.';
        redirect('index.php?page=login');
    }
}

if ($page === 'logout') {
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
