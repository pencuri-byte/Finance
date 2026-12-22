<?php
declare(strict_types=1);

require_once __DIR__ . '/app/helpers/functions.php';
require_once APP_PATH . '/config/database.php';
require_once APP_PATH . '/models/SchemaModel.php';
require_once APP_PATH . '/models/UserModel.php';
require_once APP_PATH . '/models/CategoryModel.php';

$homePage = isset($_SESSION['user_id'])
    ? (is_admin() ? 'admin_users' : 'dashboard')
    : 'login';

$page = (string)($_GET['page'] ?? $homePage);
$validPages = [
    'login',
    'register',
    'otp',
    'forgot_password',
    'reset_password',
    'logout',
    'dashboard',
    'transactions',
    'categories',
    'budgets',
    'history',
    'settings',
    'account',
    'admin_users',
    'admin_categories',
    'admin_settings',
];
$publicPages = ['login', 'register', 'otp', 'forgot_password', 'reset_password'];
$adminPages = ['admin_users', 'admin_categories', 'admin_settings'];

if (!in_array($page, $validPages, true)) {
    set_flash('Halaman tidak ditemukan.', 'warning');
    redirect('index.php?page=' . $homePage);
}

if (!in_array($page, $publicPages, true) && $page !== 'logout') {
    require_login();
    SchemaModel::ensureSchema($pdo);
    $userId = (int)$_SESSION['user_id'];

    $sessionUser = UserModel::findById($pdo, $userId);
    if (!$sessionUser || (int)($sessionUser['is_active'] ?? 1) === 0) {
        $_SESSION = [];
        session_destroy();
        session_start();
        set_flash('Sesi berakhir atau akun Anda sedang dinonaktifkan oleh Administrator.', 'danger');
        redirect('index.php?page=login');
    }

    $_SESSION['nama_user'] = $sessionUser['nama_user'];
    $_SESSION['username'] = $sessionUser['username'];
    $_SESSION['foto_profil'] = $sessionUser['foto_profil'] ?: null;
    $_SESSION['role'] = (($sessionUser['role'] ?? 'user') === 'admin') ? 'admin' : 'user';

    if ($_SESSION['role'] === 'user' && empty($_SESSION['_categories_seeded'])) {
        CategoryModel::seedDefaultsIfNeeded($pdo, $userId);
        $_SESSION['_categories_seeded'] = true;
    }
}

if (in_array($page, $publicPages, true) && isset($_SESSION['user_id'])) {
    redirect('index.php?page=' . (is_admin() ? 'admin_users' : 'dashboard'));
}

if (in_array($page, ['login', 'register', 'otp', 'forgot_password', 'reset_password', 'logout'], true)) {
    require_once APP_PATH . '/controllers/AuthController.php';
    match ($page) {
        'login' => AuthController::login($pdo),
        'register' => AuthController::register($pdo),
        'forgot_password' => AuthController::forgotPassword($pdo),
        'otp' => AuthController::otp($pdo),
        'reset_password' => AuthController::resetPassword($pdo),
        'logout' => AuthController::logout(),
    };
} elseif (in_array($page, $adminPages, true)) {
    require_admin();
    require_once APP_PATH . '/controllers/AdminController.php';
    match ($page) {
        'admin_users' => AdminController::users($pdo),
        'admin_categories' => AdminController::categories($pdo),
        'admin_settings' => AdminController::settings($pdo),
    };
} else {
    require_user();
    if ($page === 'dashboard') {
        require_once APP_PATH . '/controllers/DashboardController.php';
        DashboardController::index($pdo);
    } elseif ($page === 'transactions') {
        require_once APP_PATH . '/controllers/TransactionController.php';
        TransactionController::index($pdo);
    } elseif ($page === 'categories') {
        require_once APP_PATH . '/controllers/CategoryController.php';
        CategoryController::index($pdo);
    } elseif ($page === 'budgets') {
        require_once APP_PATH . '/controllers/BudgetController.php';
        BudgetController::index($pdo);
    } elseif ($page === 'history') {
        require_once APP_PATH . '/controllers/HistoryController.php';
        HistoryController::index($pdo);
    } elseif (in_array($page, ['settings', 'account'], true)) {
        require_once APP_PATH . '/controllers/SettingsController.php';
        SettingsController::index($pdo);
    }
}
