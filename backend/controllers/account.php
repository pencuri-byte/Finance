<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers.php';
require_login();

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT id_user, username, email, nama_user, password FROM pengguna WHERE id_user = ? LIMIT 1');
$stmt->execute([$userId]);
$accountUser = $stmt->fetch();

if (!$accountUser) {
    redirect('index.php?page=logout');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $currentPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['password_confirm'] ?? '';

    if (!password_verify($currentPass, $accountUser['password'])) {
        $_SESSION['flash'] = 'Password saat ini tidak sesuai.';
        redirect('index.php?page=account');
    }

    if (strlen($newPass) < 8) {
        $_SESSION['flash'] = 'Password baru minimal 8 karakter.';
        redirect('index.php?page=account');
    }

    if ($newPass !== $confirmPass) {
        $_SESSION['flash'] = 'Konfirmasi password baru tidak cocok.';
        redirect('index.php?page=account');
    }

    $upd = $pdo->prepare('UPDATE pengguna SET password = ? WHERE id_user = ?');
    $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), $userId]);

    session_regenerate_id(true);
    $_SESSION['flash'] = 'Password akun berhasil diperbarui.';
    redirect('index.php?page=account');
}
