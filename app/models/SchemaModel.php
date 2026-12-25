<?php
declare(strict_types=1);

class SchemaModel {
    public static function ensureSchema(PDO $pdo): void {
        static $checkedInRequest = false;
        if ($checkedInRequest) {
            return;
        }
        $checkedInRequest = true;

        if (!empty($_SESSION['_schema_v5_ok'])) {
            self::ensureAdminAccount($pdo);
            return;
        }

        try {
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
                $pdo->exec('ALTER TABLE pengguna ADD COLUMN email VARCHAR(120) NULL UNIQUE AFTER username');
            }

            $colVerified = $pdo->query("SHOW COLUMNS FROM pengguna LIKE 'is_verified'")->fetch();
            if (!$colVerified) {
                $pdo->exec('ALTER TABLE pengguna ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 1 AFTER password');
            }

            $colRole = $pdo->query("SHOW COLUMNS FROM pengguna LIKE 'role'")->fetch();
            if (!$colRole) {
                $pdo->exec("ALTER TABLE pengguna ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER password");
            }

            $colActive = $pdo->query("SHOW COLUMNS FROM pengguna LIKE 'is_active'")->fetch();
            if (!$colActive) {
                $pdo->exec('ALTER TABLE pengguna ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER is_verified');
            }

            $colPhoto = $pdo->query("SHOW COLUMNS FROM pengguna LIKE 'foto_profil'")->fetch();
            if (!$colPhoto) {
                $pdo->exec('ALTER TABLE pengguna ADD COLUMN foto_profil VARCHAR(255) NULL DEFAULT NULL AFTER nama_user');
            }

            $colUserBudget = $pdo->query("SHOW COLUMNS FROM pengguna LIKE 'batas_budget'")->fetch();
            if (!$colUserBudget) {
                $pdo->exec('ALTER TABLE pengguna ADD COLUMN batas_budget DECIMAL(15,2) NULL DEFAULT NULL AFTER foto_profil');
            }

            $colTujuan = $pdo->query("SHOW COLUMNS FROM otp_codes LIKE 'tujuan'")->fetch();
            $tujuanType = (string)($colTujuan['Type'] ?? '');
            if ($colTujuan && (
                stripos($tujuanType, 'reset_password') === false ||
                stripos($tujuanType, 'login') === false ||
                stripos($tujuanType, 'bind_email') === false
            )) {
                $pdo->exec("ALTER TABLE otp_codes MODIFY COLUMN tujuan ENUM('register','reset_password','login','bind_email') NOT NULL");
            }

            $colCatBudget = $pdo->query("SHOW COLUMNS FROM kategori LIKE 'batas_anggaran'")->fetch();
            if (!$colCatBudget) {
                $pdo->exec('ALTER TABLE kategori ADD COLUMN batas_anggaran DECIMAL(15,2) NULL DEFAULT NULL AFTER nama_kategori');
            }

            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS kategori_bawaan (
                    id_bawaan INT AUTO_INCREMENT PRIMARY KEY,
                    nama_kategori VARCHAR(50) NOT NULL UNIQUE,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB"
            );

            $countDefault = (int)$pdo->query('SELECT COUNT(*) FROM kategori_bawaan')->fetchColumn();
            if ($countDefault === 0) {
                $insDefault = $pdo->prepare('INSERT IGNORE INTO kategori_bawaan (nama_kategori) VALUES (?)');
                foreach (default_categories() as $catName) {
                    $insDefault->execute([$catName]);
                }
            }

            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS rate_limits (
                    id_limit INT AUTO_INCREMENT PRIMARY KEY,
                    scope VARCHAR(40) NOT NULL,
                    rate_key CHAR(64) NOT NULL,
                    attempts INT UNSIGNED NOT NULL DEFAULT 0,
                    first_attempt_at DATETIME NOT NULL,
                    locked_until DATETIME NULL DEFAULT NULL,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY uq_rate_scope_key (scope, rate_key),
                    INDEX idx_rate_updated (updated_at)
                ) ENGINE=InnoDB"
            );

            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS security_logs (
                    id_log INT AUTO_INCREMENT PRIMARY KEY,
                    id_user INT NULL DEFAULT NULL,
                    event_type VARCHAR(50) NOT NULL,
                    ip_address VARCHAR(45) NOT NULL,
                    detail VARCHAR(255) NOT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    CONSTRAINT fk_seclog_pengguna FOREIGN KEY (id_user)
                        REFERENCES pengguna(id_user) ON DELETE SET NULL,
                    INDEX idx_seclog_created (created_at),
                    INDEX idx_seclog_event (event_type)
                ) ENGINE=InnoDB"
            );

            self::ensureAdminAccount($pdo);

            $_SESSION['_schema_v5_ok'] = true;
        } catch (PDOException $e) {
            // Abaikan bila hak ALTER/CREATE tidak tersedia di konteks tertentu.
        }
    }

    public static function ensureAdminAccount(PDO $pdo): void {
        static $adminCheckedInRequest = false;
        if ($adminCheckedInRequest) {
            return;
        }
        $adminCheckedInRequest = true;

        try {
            $existingAdmin = $pdo->query("SELECT id_user FROM pengguna WHERE role = 'admin' AND username = 'admin' LIMIT 1")->fetch();
            if (!$existingAdmin) {
                $adminByUsername = $pdo->prepare('SELECT id_user FROM pengguna WHERE username = ? LIMIT 1');
                $adminByUsername->execute(['admin']);
                $adminRow = $adminByUsername->fetch();

                if ($adminRow) {
                    $updAdmin = $pdo->prepare("UPDATE pengguna SET role = 'admin', is_verified = 1, is_active = 1 WHERE id_user = ?");
                    $updAdmin->execute([(int)$adminRow['id_user']]);
                } else {
                    $adminEmail = admin_otp_email();
                    $emailCheck = $pdo->prepare('SELECT id_user FROM pengguna WHERE email = ? LIMIT 1');
                    $emailCheck->execute([$adminEmail]);
                    $dbAdminEmail = $emailCheck->fetch() ? null : $adminEmail;

                    $defaultPass = (string)env('ADMIN_DEFAULT_PASSWORD', 'AdminFinance123!');
                    if ($defaultPass === '') {
                        $defaultPass = 'AdminFinance123!';
                    }

                    $insAdmin = $pdo->prepare(
                        "INSERT INTO pengguna (username, email, nama_user, password, role, is_verified, is_active)
                         VALUES ('admin', ?, 'Admin Sistem', ?, 'admin', 1, 1)"
                    );
                    $insAdmin->execute([$dbAdminEmail, password_hash($defaultPass, PASSWORD_DEFAULT)]);
                }
            }

            if (admin_demo_enabled()) {
                $demoUser = admin_demo_username();
                $demoStmt = $pdo->prepare('SELECT id_user FROM pengguna WHERE username = ? LIMIT 1');
                $demoStmt->execute([$demoUser]);
                if (!$demoStmt->fetch()) {
                    $demoEmailCandidate = 'admin.demo@financenote.local';
                    $demoEmailCheck = $pdo->prepare('SELECT id_user FROM pengguna WHERE email = ? LIMIT 1');
                    $demoEmailCheck->execute([$demoEmailCandidate]);
                    $dbDemoEmail = $demoEmailCheck->fetch() ? null : $demoEmailCandidate;

                    $demoPass = (string)env('ADMIN_DEMO_PASSWORD', 'AdminDemo123!');
                    if ($demoPass === '') {
                        $demoPass = 'AdminDemo123!';
                    }

                    $insDemo = $pdo->prepare(
                        "INSERT INTO pengguna (username, email, nama_user, password, role, is_verified, is_active)
                         VALUES (?, ?, 'Admin Demo (Penguji)', ?, 'admin', 1, 1)"
                    );
                    $insDemo->execute([$demoUser, $dbDemoEmail, password_hash($demoPass, PASSWORD_DEFAULT)]);
                }
            }
        } catch (PDOException $e) {
            // Abaikan bila tabel pengguna belum tersedia atau hak INSERT tidak ada.
        }
    }
}
