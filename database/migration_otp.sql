USE financenote;

ALTER TABLE pengguna
  ADD COLUMN email VARCHAR(120) NULL UNIQUE AFTER username,
  ADD COLUMN foto_profil VARCHAR(255) NULL DEFAULT NULL AFTER nama_user,
  ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 1 AFTER password;

CREATE TABLE IF NOT EXISTS otp_codes (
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
) ENGINE=InnoDB;
