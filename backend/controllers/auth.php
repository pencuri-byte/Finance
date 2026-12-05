<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers.php';

$page = $_GET['page'] ?? 'login';

if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $nama = trim($_POST['nama_user'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $nama === '' || mb_strlen($username) > 50 || mb_strlen($nama) > 100 || strlen($password) < 8) {
        $_SESSION['flash'] = 'Lengkapi data (username maks 50, nama maks 100, password min 8 karakter).';
        redirect('index.php?page=register');
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO pengguna (username, nama_user, password) VALUES (?, ?, ?)');
        $stmt->execute([$username, $nama, password_hash($password, PASSWORD_DEFAULT)]);
        $_SESSION['flash'] = 'Akun berhasil dibuat. Silakan login.';
        redirect('index.php?page=login');
    } catch (PDOException $e) {
        $_SESSION['flash'] = 'Username sudah digunakan atau data tidak valid.';
        redirect('index.php?page=register');
    }
}

if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $_SESSION['flash'] = 'Username dan password wajib diisi.';
        redirect('index.php?page=login');
    }

    $stmt = $pdo->prepare('SELECT id_user, nama_user, username, password FROM pengguna WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama_user'] = $user['nama_user'];
        redirect('index.php?page=dashboard');
    }

    $_SESSION['flash'] = 'Username atau password salah.';
    redirect('index.php?page=login');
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
