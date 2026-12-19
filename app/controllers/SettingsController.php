<?php
declare(strict_types=1);

require_once APP_PATH . '/models/UserModel.php';
require_once APP_PATH . '/models/BudgetModel.php';

class SettingsController {
    private static function removeOldAvatarFile(?string $relativePath): void {
        if (!is_string($relativePath) || $relativePath === '') {
            return;
        }
        if (!str_starts_with($relativePath, 'frontend/assets/uploads/avatars/')) {
            return;
        }
        $fullPath = BASE_PATH . '/' . $relativePath;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public static function index(PDO $pdo): void {
        $userId = (int)$_SESSION['user_id'];
        $accountUser = UserModel::findById($pdo, $userId);
        if (!$accountUser) {
            redirect('index.php?page=logout');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = (string)($_POST['action'] ?? 'update_password');

            if ($action === 'update_name') {
                $newName = trim((string)($_POST['nama_user'] ?? ''));
                if ($newName === '' || mb_strlen($newName) > 100) {
                    set_flash('Nama lengkap wajib diisi (maksimal 100 karakter).', 'danger');
                    redirect('index.php?page=settings');
                }
                UserModel::updateName($pdo, $userId, $newName);
                $_SESSION['nama_user'] = $newName;
                set_flash('Nama profil berhasil diperbarui.', 'success');
                redirect('index.php?page=settings');
            }

            if ($action === 'update_photo') {
                $file = $_FILES['foto_profil'] ?? null;
                if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    set_flash('Pilih file foto terlebih dahulu.', 'danger');
                    redirect('index.php?page=settings');
                }
                if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                    set_flash('Upload foto gagal (maksimal ukuran 2 MB).', 'danger');
                    redirect('index.php?page=settings');
                }

                $size = (int)($file['size'] ?? 0);
                $tmpPath = (string)($file['tmp_name'] ?? '');
                if ($size <= 0 || $size > 2 * 1024 * 1024 || $tmpPath === '' || !is_uploaded_file($tmpPath)) {
                    set_flash('Ukuran foto maksimal 2 MB.', 'danger');
                    redirect('index.php?page=settings');
                }

                $allowedMime = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string)$finfo->file($tmpPath);
                $imgInfo = @getimagesize($tmpPath);

                if (!isset($allowedMime[$mime]) || $imgInfo === false || ($imgInfo[0] ?? 0) <= 0 || ($imgInfo[1] ?? 0) <= 0) {
                    set_flash('Format foto harus JPG, PNG, atau WebP yang valid.', 'danger');
                    redirect('index.php?page=settings');
                }

                $uploadDir = BASE_PATH . '/frontend/assets/uploads/avatars';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                    set_flash('Gagal menyiapkan folder upload foto.', 'danger');
                    redirect('index.php?page=settings');
                }

                $filename = 'avatar_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMime[$mime];
                $destPath = $uploadDir . '/' . $filename;
                $relPath = 'frontend/assets/uploads/avatars/' . $filename;

                if (!move_uploaded_file($tmpPath, $destPath)) {
                    set_flash('Gagal menyimpan file foto ke server.', 'danger');
                    redirect('index.php?page=settings');
                }

                self::removeOldAvatarFile($accountUser['foto_profil'] ?? null);
                UserModel::updatePhoto($pdo, $userId, $relPath);
                $_SESSION['foto_profil'] = $relPath;
                set_flash('Foto profil berhasil diperbarui.', 'success');
                redirect('index.php?page=settings');
            }

            if ($action === 'delete_photo') {
                self::removeOldAvatarFile($accountUser['foto_profil'] ?? null);
                UserModel::updatePhoto($pdo, $userId, null);
                $_SESSION['foto_profil'] = null;
                set_flash('Foto profil berhasil dihapus.', 'success');
                redirect('index.php?page=settings');
            }

            $currentPass = (string)($_POST['current_password'] ?? '');
            $newPass = (string)($_POST['new_password'] ?? '');
            $confirmPass = (string)($_POST['password_confirm'] ?? '');

            if (!password_verify($currentPass, $accountUser['password'])) {
                set_flash('Password saat ini tidak sesuai.', 'danger');
                redirect('index.php?page=settings');
            }
            if (strlen($newPass) < 8) {
                set_flash('Password baru minimal 8 karakter.', 'danger');
                redirect('index.php?page=settings');
            }
            if ($newPass !== $confirmPass) {
                set_flash('Konfirmasi password baru tidak cocok.', 'danger');
                redirect('index.php?page=settings');
            }

            UserModel::updatePassword($pdo, $userId, password_hash($newPass, PASSWORD_DEFAULT));
            session_regenerate_id(true);
            set_flash('Password akun berhasil diperbarui.', 'success');
            redirect('index.php?page=settings');
        }

        render_view('settings/index', [
            'page' => 'settings',
            'pageTitle' => 'Pengaturan - FinanceNote',
            'budgetAlert' => BudgetModel::getCurrentAlertSummary($pdo, $userId),
            'accountUser' => $accountUser,
        ]);
    }
}
