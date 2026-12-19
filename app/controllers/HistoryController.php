<?php
declare(strict_types=1);

require_once APP_PATH . '/models/HistoryModel.php';
require_once APP_PATH . '/models/BudgetModel.php';

class HistoryController {
    public static function index(PDO $pdo): void {
        $userId = (int)$_SESSION['user_id'];
        $history = HistoryModel::getRecentByUser($pdo, $userId, 100);

        render_view('history/index', [
            'page' => 'history',
            'pageTitle' => 'Riwayat Aktivitas - FinanceNote',
            'budgetAlert' => BudgetModel::getCurrentAlertSummary($pdo, $userId),
            'history' => $history,
        ]);
    }
}
