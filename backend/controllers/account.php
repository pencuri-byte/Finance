<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers.php';
require_login();
sync_user_session($pdo);

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT id_user, username, email, nama_user, foto_profil, password FROM pengguna WHERE id_user = ? LIMIT 1');
$stmt->execute([$userId]);
$accountUser = $stmt->fetch();

if (!$accountUser) {
    redirect('index.php?page=logout');
}

function remove_old_avatar_file(?string $relativePath): void {
    if (!is_string($relativePath) || $relativePath === '') {
        return;
    }
    if (!str_starts_with($relativePath, 'frontend/assets/uploads/avatars/')) {
        return;
    }
    $fullPath = __DIR__ . '/../../' . $relativePath;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'update_password';

    if ($action === 'update_name') {
        $newName = trim((string)($_POST['nama_user'] ?? ''));
        if ($newName === '' || mb_strlen($newName) > 100) {
            $_SESSION['flash'] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
            redirect('index.php?page=settings');
        }

        $upd = $pdo->prepare('UPDATE pengguna SET nama_user = ? WHERE id_user = ?');
        $upd->execute([$newName, $userId]);
        $_SESSION['nama_user'] = $newName;
        $_SESSION['flash'] = 'Nama profil berhasil diperbarui.';
        redirect('index.php?page=settings');
    }

    if ($action === 'update_photo') {
        $file = $_FILES['foto_profil'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $_SESSION['flash'] = 'Pilih file foto terlebih dahulu.';
            redirect('index.php?page=settings');
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $_SESSION['flash'] = 'Upload foto gagal (maksimal ukuran 2 MB).';
            redirect('index.php?page=settings');
        }

        $size = (int)($file['size'] ?? 0);
        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($size <= 0 || $size > 2 * 1024 * 1024 || $tmpPath === '' || !is_uploaded_file($tmpPath)) {
            $_SESSION['flash'] = 'Ukuran foto maksimal 2 MB.';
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
            $_SESSION['flash'] = 'Format foto harus JPG, PNG, atau WebP yang valid.';
            redirect('index.php?page=settings');
        }

        $uploadDir = __DIR__ . '/../../frontend/assets/uploads/avatars';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            $_SESSION['flash'] = 'Gagal menyiapkan folder upload foto.';
            redirect('index.php?page=settings');
        }

        $filename = 'avatar_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMime[$mime];
        $destPath = $uploadDir . '/' . $filename;
        $relPath = 'frontend/assets/uploads/avatars/' . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            $_SESSION['flash'] = 'Gagal menyimpan file foto ke server.';
            redirect('index.php?page=settings');
        }

        remove_old_avatar_file($accountUser['foto_profil'] ?? null);
        $upd = $pdo->prepare('UPDATE pengguna SET foto_profil = ? WHERE id_user = ?');
        $upd->execute([$relPath, $userId]);
        $_SESSION['foto_profil'] = $relPath;
        $_SESSION['flash'] = 'Foto profil berhasil diperbarui.';
        redirect('index.php?page=settings');
    }

    if ($action === 'delete_photo') {
        remove_old_avatar_file($accountUser['foto_profil'] ?? null);
        $upd = $pdo->prepare('UPDATE pengguna SET foto_profil = NULL WHERE id_user = ?');
        $upd->execute([$userId]);
        $_SESSION['foto_profil'] = null;
        $_SESSION['flash'] = 'Foto profil berhasil dihapus.';
        redirect('index.php?page=settings');
    }

    $currentPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['password_confirm'] ?? '';

    if (!password_verify($currentPass, $accountUser['password'])) {
        $_SESSION['flash'] = 'Password saat ini tidak sesuai.';
        redirect('index.php?page=settings');
    }

    if (strlen($newPass) < 8) {
        $_SESSION['flash'] = 'Password baru minimal 8 karakter.';
        redirect('index.php?page=settings');
    }

    if ($newPass !== $confirmPass) {
        $_SESSION['flash'] = 'Konfirmasi password baru tidak cocok.';
        redirect('index.php?page=settings');
    }

    $upd = $pdo->prepare('UPDATE pengguna SET password = ? WHERE id_user = ?');
    $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), $userId]);

    session_regenerate_id(true);
    $_SESSION['flash'] = 'Password akun berhasil diperbarui.';
    redirect('index.php?page=settings');
}
