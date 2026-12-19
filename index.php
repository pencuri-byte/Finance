<?php
declare(strict_types=1);

require_once __DIR__ . '/app/helpers/functions.php';
require_once APP_PATH . '/config/database.php';
require_once APP_PATH . '/models/SchemaModel.php';
require_once APP_PATH . '/models/UserModel.php';
require_once APP_PATH . '/models/CategoryModel.php';

$page = (string)($_GET['page'] ?? (isset($_SESSION['user_id']) ? 'dashboard' : 'login'));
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
];
$publicPages = ['login', 'register', 'otp', 'forgot_password', 'reset_password'];

if (!in_array($page, $validPages, true)) {
    set_flash('Halaman tidak ditemukan.', 'warning');
    redirect(isset($_SESSION['user_id']) ? 'index.php?page=dashboard' : 'index.php?page=login');
}

if (!in_array($page, $publicPages, true) && $page !== 'logout') {
    require_login();
    SchemaModel::ensureSchema($pdo);
    $userId = (int)$_SESSION['user_id'];

    if (empty($_SESSION['_categories_seeded'])) {
        CategoryModel::seedDefaultsIfNeeded($pdo, $userId);
        $_SESSION['_categories_seeded'] = true;
    }

    if (!array_key_exists('foto_profil', $_SESSION)) {
        $sessionUser = UserModel::findById($pdo, $userId);
        if ($sessionUser) {
            $_SESSION['nama_user'] = $sessionUser['nama_user'];
            $_SESSION['username'] = $sessionUser['username'];
            $_SESSION['foto_profil'] = $sessionUser['foto_profil'] ?: null;
        } else {
            $_SESSION['foto_profil'] = null;
        }
    }
}

if (in_array($page, $publicPages, true) && isset($_SESSION['user_id'])) {
    redirect('index.php?page=dashboard');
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
} elseif ($page === 'dashboard') {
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
