<?php
declare(strict_types=1);

require_once APP_PATH . '/models/AdminModel.php';
require_once APP_PATH . '/models/UserModel.php';

class AdminController {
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

        render_view('admin/users', [
            'page' => 'admin_users',
            'pageTitle' => 'Kelola Akun Pengguna - Panel Admin FinanceNote',
            'stats' => $stats,
            'users' => $users,
            'defaultCategories' => $defaultCategories,
            'q' => $q,
            'statusFilter' => $statusFilter,
            'editEmailUser' => $editEmailUser,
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
            redirect('index.php?page=logout');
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
                if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    set_flash('Pilih file foto terlebih dahulu.', 'danger');
                    redirect('index.php?page=admin_settings#section-photo');
                }
                if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                    set_flash('Upload foto gagal (maksimal ukuran 2 MB).', 'danger');
                    redirect('index.php?page=admin_settings#section-photo');
                }

                $size = (int)($file['size'] ?? 0);
                $tmpPath = (string)($file['tmp_name'] ?? '');
                if ($size <= 0 || $size > 2 * 1024 * 1024 || $tmpPath === '' || !is_uploaded_file($tmpPath)) {
                    set_flash('Ukuran foto maksimal 2 MB.', 'danger');
                    redirect('index.php?page=admin_settings#section-photo');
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
                    redirect('index.php?page=admin_settings#section-photo');
                }

                $uploadDir = BASE_PATH . '/frontend/assets/uploads/avatars';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                    set_flash('Gagal menyiapkan folder upload foto.', 'danger');
                    redirect('index.php?page=admin_settings#section-photo');
                }

                $filename = 'avatar_admin_' . $adminId . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMime[$mime];
                $destPath = $uploadDir . '/' . $filename;
                $relPath = 'frontend/assets/uploads/avatars/' . $filename;

                if (!move_uploaded_file($tmpPath, $destPath)) {
                    set_flash('Gagal menyimpan file foto ke server.', 'danger');
                    redirect('index.php?page=admin_settings#section-photo');
                }

                self::removeOldAvatarFile($accountUser['foto_profil'] ?? null);
                UserModel::updatePhoto($pdo, $adminId, $relPath);
                $_SESSION['foto_profil'] = $relPath;
                set_flash('Foto profil Administrator berhasil diperbarui.', 'success');
                redirect('index.php?page=admin_settings#section-photo');
            }

            if ($action === 'delete_photo') {
                self::removeOldAvatarFile($accountUser['foto_profil'] ?? null);
                UserModel::updatePhoto($pdo, $adminId, null);
                $_SESSION['foto_profil'] = null;
                set_flash('Foto profil Administrator berhasil dihapus.', 'success');
                redirect('index.php?page=admin_settings#section-photo');
            }

            $currentPass = (string)($_POST['current_password'] ?? '');
            $newPass = (string)($_POST['new_password'] ?? '');
            $confirmPass = (string)($_POST['password_confirm'] ?? '');

            if (!password_verify($currentPass, $accountUser['password'])) {
                set_flash('Password saat ini tidak sesuai.', 'danger');
                redirect('index.php?page=admin_settings#section-password');
            }
            if (strlen($newPass) < 8) {
                set_flash('Password baru minimal 8 karakter.', 'danger');
                redirect('index.php?page=admin_settings#section-password');
            }
            if ($newPass !== $confirmPass) {
                set_flash('Konfirmasi password baru tidak cocok.', 'danger');
                redirect('index.php?page=admin_settings#section-password');
            }

            UserModel::updatePassword($pdo, $adminId, password_hash($newPass, PASSWORD_DEFAULT));
            session_regenerate_id(true);
            set_flash('Password akun Administrator berhasil diperbarui.', 'success');
            redirect('index.php?page=admin_settings#section-password');
        }

        render_view('admin/settings', [
            'page' => 'admin_settings',
            'pageTitle' => 'Mengatur Akun Admin - FinanceNote',
            'accountUser' => $accountUser,
            'adminOtpEmail' => admin_otp_email(),
        ]);
    }
}
