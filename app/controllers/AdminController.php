<?php
declare(strict_types=1);

require_once APP_PATH . '/models/AdminModel.php';
require_once APP_PATH . '/models/UserModel.php';
require_once APP_PATH . '/models/SecurityLogModel.php';

class AdminController {
    public static function users(PDO $pdo): void {
        require_admin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = (string)($_POST['action'] ?? '');

            if ($action === 'toggle_status') {
                $targetId = (int)($_POST['id_user'] ?? 0);
                $nextStatus = ((string)($_POST['next_status'] ?? '0')) === '1';
                $target = AdminModel::findRegularUserById($pdo, $targetId);

                if (!$target) {
                    set_flash('Akun pengguna tidak ditemukan.', 'danger');
                    redirect('index.php?page=admin_users');
                }

                AdminModel::setUserActiveStatus($pdo, $targetId, $nextStatus);
                $statusLabel = $nextStatus ? 'diaktifkan' : 'dinonaktifkan';
                SecurityLogModel::log($pdo, (int)$_SESSION['user_id'], 'admin_toggle_user', "Akun @{$target['username']} {$statusLabel}.");
                set_flash('Akun @' . $target['username'] . ' berhasil ' . $statusLabel . '.', 'success');
                redirect('index.php?page=admin_users');
            }

            if ($action === 'update_email') {
                $targetId = (int)($_POST['id_user'] ?? 0);
                $newEmail = strtolower(trim((string)($_POST['email'] ?? '')));
                $target = AdminModel::findRegularUserById($pdo, $targetId);

                if (!$target) {
                    set_flash('Akun pengguna tidak ditemukan.', 'danger');
                    redirect('index.php?page=admin_users');
                }
                if ($newEmail === '' || mb_strlen($newEmail) > 120 || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                    set_flash('Alamat email baru tidak valid.', 'danger');
                    redirect('index.php?page=admin_users&edit_email=' . $targetId);
                }
                if ($newEmail === admin_otp_email()) {
                    set_flash('Email tersebut dicadangkan khusus untuk Administrator.', 'danger');
                    redirect('index.php?page=admin_users&edit_email=' . $targetId);
                }
                if (AdminModel::isEmailUsedByOther($pdo, $newEmail, $targetId)) {
                    set_flash('Email tersebut sudah digunakan oleh akun lain.', 'danger');
                    redirect('index.php?page=admin_users&edit_email=' . $targetId);
                }

                AdminModel::updateUserRecoveryEmail($pdo, $targetId, $newEmail);
                SecurityLogModel::log($pdo, (int)$_SESSION['user_id'], 'admin_update_email', "Email pemulihan @{$target['username']} diperbarui.");
                set_flash('Email pemulihan akun @' . $target['username'] . ' berhasil diperbarui menjadi ' . $newEmail . '.', 'success');
                redirect('index.php?page=admin_users');
            }

            if ($action === 'quick_add_category') {
                $name = trim((string)($_POST['nama_kategori'] ?? ''));
                if ($name === '' || mb_strlen($name) > 50) {
                    set_flash('Nama kategori bawaan wajib diisi (maksimal 50 karakter).', 'danger');
                    redirect('index.php?page=admin_users');
                }
                try {
                    AdminModel::createDefaultCategory($pdo, $name);
                    set_flash('Kategori bawaan "' . $name . '" berhasil ditambahkan.', 'success');
                } catch (PDOException $e) {
                    set_flash('Kategori bawaan tersebut sudah ada.', 'warning');
                }
                redirect('index.php?page=admin_users');
            }

            if ($action === 'delete_default_category') {
                $id = (int)($_POST['id_bawaan'] ?? 0);
                if (!AdminModel::findDefaultCategory($pdo, $id)) {
                    set_flash('Kategori bawaan tidak ditemukan.', 'danger');
                } else {
                    AdminModel::deleteDefaultCategory($pdo, $id);
                    set_flash('Kategori bawaan berhasil dihapus.', 'success');
                }
                redirect('index.php?page=admin_users');
            }
        }

        $q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
        $statusFilter = (string)($_GET['status'] ?? 'semua');
        if (!in_array($statusFilter, ['semua', 'aktif', 'nonaktif', 'perlu_email'], true)) {
            $statusFilter = 'semua';
        }

        $editEmailUser = null;
        if (isset($_GET['edit_email'])) {
            $editId = filter_input(INPUT_GET, 'edit_email', FILTER_VALIDATE_INT);
            if ($editId && $editId > 0) {
                $editEmailUser = AdminModel::findRegularUserById($pdo, $editId);
            }
        }

        $stats = AdminModel::getUserStats($pdo);
        $users = AdminModel::getUsersFiltered($pdo, $q, $statusFilter);
        $defaultCategories = AdminModel::getDefaultCategories($pdo);
        $currentAdmin = UserModel::findById($pdo, (int)$_SESSION['user_id']);
        $isDemoAdmin = $currentAdmin ? is_admin_demo_username((string)$currentAdmin['username']) : false;
        $usingDefaultPassword = (!$isDemoAdmin && $currentAdmin)
            ? password_verify('AdminFinance123!', (string)$currentAdmin['password'])
            : false;

        render_view('admin/users', [
            'page' => 'admin_users',
            'pageTitle' => 'Kelola Akun Pengguna - Panel Admin FinanceNote',
            'stats' => $stats,
            'users' => $users,
            'defaultCategories' => $defaultCategories,
            'q' => $q,
            'statusFilter' => $statusFilter,
            'editEmailUser' => $editEmailUser,
            'usingDefaultPassword' => $usingDefaultPassword,
        ]);
    }

    public static function categories(PDO $pdo): void {
        require_admin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = (string)($_POST['action'] ?? 'save');

            if ($action === 'delete') {
                $id = (int)($_POST['id_bawaan'] ?? 0);
                if (!AdminModel::findDefaultCategory($pdo, $id)) {
                    set_flash('Kategori bawaan tidak ditemukan.', 'danger');
                } else {
                    AdminModel::deleteDefaultCategory($pdo, $id);
                    set_flash('Kategori bawaan berhasil dihapus.', 'success');
                }
                redirect('index.php?page=admin_categories');
            }

            $id = (int)($_POST['id_bawaan'] ?? 0);
            $name = trim((string)($_POST['nama_kategori'] ?? ''));

            if ($name === '' || mb_strlen($name) > 50) {
                set_flash('Nama kategori bawaan wajib diisi (maksimal 50 karakter).', 'danger');
                redirect($id > 0 ? 'index.php?page=admin_categories&edit=' . $id : 'index.php?page=admin_categories');
            }

            try {
                if ($id > 0) {
                    if (!AdminModel::findDefaultCategory($pdo, $id)) {
                        set_flash('Kategori bawaan tidak ditemukan.', 'danger');
                        redirect('index.php?page=admin_categories');
                    }
                    AdminModel::updateDefaultCategory($pdo, $id, $name);
                    set_flash('Kategori bawaan berhasil diperbarui.', 'success');
                } else {
                    AdminModel::createDefaultCategory($pdo, $name);
                    set_flash('Kategori bawaan "' . $name . '" berhasil ditambahkan.', 'success');
                }
            } catch (PDOException $e) {
                set_flash('Kategori bawaan sudah ada atau tidak valid.', 'danger');
                if ($id > 0) {
                    redirect('index.php?page=admin_categories&edit=' . $id);
                }
            }
            redirect('index.php?page=admin_categories');
        }

        $editCategory = null;
        if (isset($_GET['edit'])) {
            $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
            if ($editId && $editId > 0) {
                $editCategory = AdminModel::findDefaultCategory($pdo, $editId);
                if (!$editCategory) {
                    set_flash('Kategori bawaan tidak ditemukan.', 'danger');
                    redirect('index.php?page=admin_categories');
                }
            }
        }

        $defaultCategories = AdminModel::getDefaultCategories($pdo);

        render_view('admin/categories', [
            'page' => 'admin_categories',
            'pageTitle' => 'Kategori Bawaan - Panel Admin FinanceNote',
            'defaultCategories' => $defaultCategories,
            'editCategory' => $editCategory,
        ]);
    }

    public static function settings(PDO $pdo): void {
        require_admin();

        $adminId = (int)$_SESSION['user_id'];
        $accountUser = UserModel::findById($pdo, $adminId);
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
                    redirect('index.php?page=admin_settings#section-name');
                }
                UserModel::updateName($pdo, $adminId, $newName);
                $_SESSION['nama_user'] = $newName;
                set_flash('Nama profil Administrator berhasil diperbarui.', 'success');
                redirect('index.php?page=admin_settings#section-name');
            }

            if ($action === 'update_photo') {
                $file = $_FILES['foto_profil'] ?? null;
                if (!is_array($file)) {
                    set_flash('Pilih file foto terlebih dahulu.', 'danger');
                    redirect('index.php?page=admin_settings#section-photo');
                }

                $upload = process_and_save_avatar($file, 'avatar_admin', $adminId);
                if (!$upload['success']) {
                    set_flash($upload['error'], 'danger');
                    redirect('index.php?page=admin_settings#section-photo');
                }

                remove_old_avatar_file($accountUser['foto_profil'] ?? null);
                UserModel::updatePhoto($pdo, $adminId, $upload['path']);
                $_SESSION['foto_profil'] = $upload['path'];
                set_flash('Foto profil Administrator berhasil diperbarui.', 'success');
                redirect('index.php?page=admin_settings#section-photo');
            }

            if ($action === 'delete_photo') {
                remove_old_avatar_file($accountUser['foto_profil'] ?? null);
                UserModel::updatePhoto($pdo, $adminId, null);
                $_SESSION['foto_profil'] = null;
                set_flash('Foto profil Administrator berhasil dihapus.', 'success');
                redirect('index.php?page=admin_settings#section-photo');
            }

            $isDemoAdmin = is_admin_demo_username((string)($accountUser['username'] ?? ''));
            if ($isDemoAdmin) {
                set_flash('Password akun admin_demo dikunci agar tetap dapat digunakan selama masa penilaian.', 'warning');
                redirect('index.php?page=admin_settings#section-password');
            }

            $currentPass = (string)($_POST['current_password'] ?? '');
            $newPass = (string)($_POST['new_password'] ?? '');
            $confirmPass = (string)($_POST['password_confirm'] ?? '');

            if (!password_verify($currentPass, $accountUser['password'])) {
                set_flash('Password saat ini tidak sesuai.', 'danger');
                redirect('index.php?page=admin_settings#section-password');
            }
            if ($newPass === $currentPass) {
                set_flash('Password baru harus berbeda dari password saat ini.', 'danger');
                redirect('index.php?page=admin_settings#section-password');
            }
            $passError = validate_password_strength($newPass, true);
            if ($passError !== null) {
                set_flash($passError, 'danger');
                redirect('index.php?page=admin_settings#section-password');
            }
            if ($newPass !== $confirmPass) {
                set_flash('Konfirmasi password baru tidak cocok.', 'danger');
                redirect('index.php?page=admin_settings#section-password');
            }

            UserModel::updatePassword($pdo, $adminId, password_hash($newPass, PASSWORD_DEFAULT));
            session_regenerate_id(true);
            $_SESSION['_regenerated_at'] = time();
            SecurityLogModel::log($pdo, $adminId, 'password_changed', 'Password akun Administrator diperbarui.');
            set_flash('Password akun Administrator berhasil diperbarui.', 'success');
            redirect('index.php?page=admin_settings#section-password');
        }

        $isDemoAdmin = is_admin_demo_username((string)($accountUser['username'] ?? ''));
        $usingDefaultPassword = $isDemoAdmin ? false : password_verify('AdminFinance123!', (string)$accountUser['password']);
        $securityLogs = SecurityLogModel::getRecentEvents($pdo, 10);

        render_view('admin/settings', [
            'page' => 'admin_settings',
            'pageTitle' => 'Mengatur Akun Admin - FinanceNote',
            'accountUser' => $accountUser,
            'adminOtpEmail' => admin_otp_email(),
            'usingDefaultPassword' => $usingDefaultPassword,
            'securityLogs' => $securityLogs,
        ]);
    }
}
