<?php
declare(strict_types=1);

class SchemaModel {
    public static function ensureSchema(PDO $pdo): void {
        static $checkedInRequest = false;
        if ($checkedInRequest || !empty($_SESSION['_schema_v2_ok'])) {
            return;
        }
        $checkedInRequest = true;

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

            $colPhoto = $pdo->query("SHOW COLUMNS FROM pengguna LIKE 'foto_profil'")->fetch();
            if (!$colPhoto) {
                $pdo->exec('ALTER TABLE pengguna ADD COLUMN foto_profil VARCHAR(255) NULL DEFAULT NULL AFTER nama_user');
            }

            $colUserBudget = $pdo->query("SHOW COLUMNS FROM pengguna LIKE 'batas_budget'")->fetch();
            if (!$colUserBudget) {
                $pdo->exec('ALTER TABLE pengguna ADD COLUMN batas_budget DECIMAL(15,2) NULL DEFAULT NULL AFTER foto_profil');
            }

            $colTujuan = $pdo->query("SHOW COLUMNS FROM otp_codes LIKE 'tujuan'")->fetch();
            if ($colTujuan && stripos((string)($colTujuan['Type'] ?? ''), 'reset_password') === false) {
                $pdo->exec("ALTER TABLE otp_codes MODIFY COLUMN tujuan ENUM('register','reset_password','login','bind_email') NOT NULL");
            }

            $colCatBudget = $pdo->query("SHOW COLUMNS FROM kategori LIKE 'batas_anggaran'")->fetch();
            if (!$colCatBudget) {
                $pdo->exec('ALTER TABLE kategori ADD COLUMN batas_anggaran DECIMAL(15,2) NULL DEFAULT NULL AFTER nama_kategori');
            }

            $_SESSION['_schema_v2_ok'] = true;
        } catch (PDOException $e) {
            // Abaikan bila hak ALTER tidak tersedia di konteks tertentu.
        }
    }
}
