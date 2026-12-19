<?php
declare(strict_types=1);

require_once APP_PATH . '/models/TransactionModel.php';
require_once APP_PATH . '/models/BudgetModel.php';

class DashboardController {
    public static function index(PDO $pdo): void {
        $userId = (int)$_SESSION['user_id'];

        $selectedMonth = (string)($_GET['bulan'] ?? date('Y-m'));
        if (!is_valid_month($selectedMonth)) {
            $selectedMonth = date('Y-m');
        }
        $prevMonth = date('Y-m', strtotime($selectedMonth . '-01 -1 month'));

        $totals = TransactionModel::getAllTimeTotals($pdo, $userId);
        $balance = $totals['saldo'];
        $monthTotals = TransactionModel::getMonthTotals($pdo, $userId, $selectedMonth);
        $comparison = TransactionModel::getCategoryComparison($pdo, $userId, $selectedMonth, $prevMonth);
        $budgetOverview = BudgetModel::getMonthlyOverview($pdo, $userId, $selectedMonth);
        $recent = TransactionModel::getRecentByUser($pdo, $userId, 6);

        $savingRate = null;
        $savingStatus = '';
        if ($monthTotals['pemasukan'] > 0) {
            $savingRate = ($monthTotals['selisih'] / $monthTotals['pemasukan']) * 100;
            if ($savingRate >= 20.0) {
                $savingStatus = 'Keuangan sehat (>= 20%)';
            } elseif ($savingRate >= 0.0) {
                $savingStatus = 'Cukup aman, bisa ditingkatkan';
            } else {
                $savingStatus = 'Defisit (pengeluaran > pemasukan)';
            }
        }

        $currentYm = date('Y-m');
        if ($selectedMonth === $currentYm) {
            $daysElapsed = max(1, (int)date('j'));
        } else {
            $daysElapsed = max(1, (int)date('t', strtotime($selectedMonth . '-01')));
        }
        $dailyAvgExpense = $monthTotals['pengeluaran'] / $daysElapsed;

        render_view('dashboard/index', [
            'page' => 'dashboard',
            'pageTitle' => 'Dashboard - FinanceNote',
            'budgetAlert' => BudgetModel::getCurrentAlertSummary($pdo, $userId),
            'selectedMonth' => $selectedMonth,
            'selectedMonthLabel' => format_month_id($selectedMonth),
            'prevMonth' => $prevMonth,
            'prevMonthLabel' => format_month_id($prevMonth),
            'totals' => $totals,
            'balance' => $balance,
            'monthTotals' => $monthTotals,
            'comparison' => $comparison,
            'budgetOverview' => $budgetOverview,
            'savingRate' => $savingRate,
            'savingStatus' => $savingStatus,
            'daysElapsed' => $daysElapsed,
            'dailyAvgExpense' => $dailyAvgExpense,
            'recent' => $recent,
        ]);
    }
}
