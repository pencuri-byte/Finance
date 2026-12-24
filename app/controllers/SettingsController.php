<?php
declare(strict_types=1);

require_once APP_PATH . '/models/UserModel.php';
require_once APP_PATH . '/models/BudgetModel.php';
require_once APP_PATH . '/models/SecurityLogModel.php';

class SettingsController {
    public static function index(PDO $pdo): void {
        $userId = (int)$_SESSION['user_id'];
        $accountUser = UserModel::findById($pdo, $userId);
        if (!$accountUser) {
            destroy_session_completely();
            redirect('index.php?page=login');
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
                if (!is_array($file)) {
                    set_flash('Pilih file foto terlebih dahulu.', 'danger');
                    redirect('index.php?page=settings');
                }

                $upload = process_and_save_avatar($file, 'avatar', $userId);
                if (!$upload['success']) {
                    set_flash($upload['error'], 'danger');
                    redirect('index.php?page=settings');
                }

                remove_old_avatar_file($accountUser['foto_profil'] ?? null);
                UserModel::updatePhoto($pdo, $userId, $upload['path']);
                $_SESSION['foto_profil'] = $upload['path'];
                set_flash('Foto profil berhasil diperbarui.', 'success');
                redirect('index.php?page=settings');
            }

            if ($action === 'delete_photo') {
                remove_old_avatar_file($accountUser['foto_profil'] ?? null);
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
            if ($newPass === $currentPass) {
                set_flash('Password baru harus berbeda dari password saat ini.', 'danger');
                redirect('index.php?page=settings');
            }
            $passError = validate_password_strength($newPass, false);
            if ($passError !== null) {
                set_flash($passError, 'danger');
                redirect('index.php?page=settings');
            }
            if ($newPass !== $confirmPass) {
                set_flash('Konfirmasi password baru tidak cocok.', 'danger');
                redirect('index.php?page=settings');
            }

            UserModel::updatePassword($pdo, $userId, password_hash($newPass, PASSWORD_DEFAULT));
            session_regenerate_id(true);
            $_SESSION['_regenerated_at'] = time();
            SecurityLogModel::log($pdo, $userId, 'password_changed', 'Password akun pengguna diperbarui.');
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
