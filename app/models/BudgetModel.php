<?php
declare(strict_types=1);

require_once __DIR__ . '/UserModel.php';
require_once __DIR__ . '/CategoryModel.php';
require_once __DIR__ . '/TransactionModel.php';

class BudgetModel {
    private static array $alertCache = [];

    public static function evaluateLimit(float $spent, ?float $limit): array {
        if ($limit === null || $limit <= 0.0) {
            return [
                'has_limit' => false,
                'limit' => null,
                'spent' => $spent,
                'remaining' => null,
                'exceeded' => 0.0,
                'percent' => 0.0,
                'bar_percent' => 0.0,
                'status' => 'none',
                'label' => 'Belum diatur',
            ];
        }

        $percent = ($spent / $limit) * 100;
        $remaining = $limit - $spent;
        $exceeded = $spent > $limit ? ($spent - $limit) : 0.0;

        if ($spent > $limit) {
            $status = 'over';
            $label = 'Melebihi Budget';
        } elseif ($percent >= 80.0) {
            $status = 'warning';
            $label = 'Hampir Habis';
        } else {
            $status = 'ok';
            $label = 'Aman';
        }

        return [
            'has_limit' => true,
            'limit' => $limit,
            'spent' => $spent,
            'remaining' => $remaining,
            'exceeded' => $exceeded,
            'percent' => $percent,
            'bar_percent' => min(100.0, max(0.0, $percent)),
            'status' => $status,
            'label' => $label,
        ];
    }

    public static function getMonthlyOverview(PDO $pdo, int $userId, string $yearMonth): array {
        $ym = is_valid_month($yearMonth) ? $yearMonth : date('Y-m');
        $user = UserModel::findById($pdo, $userId);
        $totalBudgetLimit = ($user && $user['batas_budget'] !== null) ? (float)$user['batas_budget'] : null;

        $monthTotals = TransactionModel::getMonthTotals($pdo, $userId, $ym);
        $totalSpent = (float)$monthTotals['pengeluaran'];
        $totalEval = self::evaluateLimit($totalSpent, $totalBudgetLimit);

        $categories = CategoryModel::getAllWithStats($pdo, $userId, $ym);
        $categoryItems = [];
        $budgetedCategories = [];
        $overCategories = [];
        $warningCategories = [];
        $sumCategoryBudgets = 0.0;

        foreach ($categories as $cat) {
            $limit = $cat['batas_anggaran'] !== null ? (float)$cat['batas_anggaran'] : null;
            $spent = (float)$cat['pengeluaran_bulan_ini'];
            $eval = self::evaluateLimit($spent, $limit);

            $item = array_merge([
                'id_kategori' => (int)$cat['id_kategori'],
                'nama_kategori' => (string)$cat['nama_kategori'],
                'jumlah_transaksi' => (int)$cat['jumlah_transaksi'],
                'batas_anggaran' => $limit,
                'pengeluaran_bulan_ini' => $spent,
            ], $eval);

            $categoryItems[] = $item;
            if ($eval['has_limit']) {
                $sumCategoryBudgets += (float)$limit;
                $budgetedCategories[] = $item;
                if ($eval['status'] === 'over') {
                    $overCategories[] = $item;
                } elseif ($eval['status'] === 'warning') {
                    $warningCategories[] = $item;
                }
            }
        }

        usort($budgetedCategories, static fn(array $a, array $b): int => $b['percent'] <=> $a['percent']);

        $overCount = count($overCategories) + ($totalEval['status'] === 'over' ? 1 : 0);
        $warningCount = count($warningCategories) + ($totalEval['status'] === 'warning' ? 1 : 0);

        return [
            'month' => $ym,
            'month_label' => format_month_id($ym),
            'total_budget' => $totalEval,
            'total_spent' => $totalSpent,
            'sum_category_budgets' => $sumCategoryBudgets,
            'categories' => $categoryItems,
            'budgeted_categories' => $budgetedCategories,
            'over_categories' => $overCategories,
            'warning_categories' => $warningCategories,
            'over_count' => $overCount,
            'warning_count' => $warningCount,
            'has_any_budget' => ($totalEval['has_limit'] || count($budgetedCategories) > 0),
        ];
    }

    public static function getCurrentAlertSummary(PDO $pdo, int $userId): array {
        $ym = date('Y-m');
        $key = $userId . ':' . $ym;
        if (isset(self::$alertCache[$key])) {
            return self::$alertCache[$key];
        }

        $overview = self::getMonthlyOverview($pdo, $userId, $ym);
        self::$alertCache[$key] = [
            'month' => $ym,
            'over_count' => $overview['over_count'],
            'warning_count' => $overview['warning_count'],
            'total_status' => $overview['total_budget']['status'],
            'total_exceeded' => $overview['total_budget']['exceeded'],
            'over_categories' => $overview['over_categories'],
            'warning_categories' => $overview['warning_categories'],
        ];
        return self::$alertCache[$key];
    }

    public static function buildPostTransactionWarning(
        PDO $pdo,
        int $userId,
        int $categoryId,
        string $txDate
    ): ?array {
        $ym = is_valid_date($txDate) ? substr($txDate, 0, 7) : date('Y-m');
        $overview = self::getMonthlyOverview($pdo, $userId, $ym);
        $monthLabel = $overview['month_label'];
        $dangerParts = [];
        $warnParts = [];

        foreach ($overview['categories'] as $cat) {
            if ($cat['id_kategori'] !== $categoryId || !$cat['has_limit']) {
                continue;
            }
            if ($cat['status'] === 'over') {
                $dangerParts[] = sprintf(
                    'Kategori "%s" (%s) melebihi budget sebesar %s (terpakai %s dari %s)',
                    $cat['nama_kategori'],
                    $monthLabel,
                    rupiah($cat['exceeded']),
                    rupiah($cat['spent']),
                    rupiah($cat['limit'])
                );
            } elseif ($cat['status'] === 'warning') {
                $warnParts[] = sprintf(
                    'Kategori "%s" (%s) sudah memakai %s%% budget (sisa %s)',
                    $cat['nama_kategori'],
                    $monthLabel,
                    number_format($cat['percent'], 0, ',', '.'),
                    rupiah($cat['remaining'])
                );
            }
        }

        $total = $overview['total_budget'];
        if ($total['has_limit']) {
            if ($total['status'] === 'over') {
                $dangerParts[] = sprintf(
                    'Total pengeluaran %s melebihi budget bulanan sebesar %s (terpakai %s dari %s)',
                    $monthLabel,
                    rupiah($total['exceeded']),
                    rupiah($total['spent']),
                    rupiah($total['limit'])
                );
            } elseif ($total['status'] === 'warning') {
                $warnParts[] = sprintf(
                    'Total pengeluaran %s sudah mencapai %s%% budget bulanan (sisa %s)',
                    $monthLabel,
                    number_format($total['percent'], 0, ',', '.'),
                    rupiah($total['remaining'])
                );
            }
        }

        if ($dangerParts) {
            return [
                'type' => 'danger',
                'message' => 'Peringatan Budget! ' . implode('. ', $dangerParts) . '.',
            ];
        }
        if ($warnParts) {
            return [
                'type' => 'warning',
                'message' => 'Hampir Melebihi Budget: ' . implode('. ', $warnParts) . '.',
            ];
        }
        return null;
    }
}
