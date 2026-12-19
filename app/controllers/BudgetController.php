<?php
declare(strict_types=1);

require_once APP_PATH . '/models/UserModel.php';
require_once APP_PATH . '/models/CategoryModel.php';
require_once APP_PATH . '/models/BudgetModel.php';
require_once APP_PATH . '/models/HistoryModel.php';

class BudgetController {
    public static function index(PDO $pdo): void {
        $userId = (int)$_SESSION['user_id'];
        $selectedMonth = (string)($_GET['bulan'] ?? ($_POST['bulan'] ?? date('Y-m')));
        if (!is_valid_month($selectedMonth)) {
            $selectedMonth = date('Y-m');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = (string)($_POST['action'] ?? '');

            if ($action === 'save_total') {
                $parsed = parse_optional_budget($_POST['batas_budget'] ?? '');
                if (!$parsed['valid']) {
                    set_flash('Target total budget harus berupa angka >= 0.', 'danger');
                    redirect('index.php?page=budgets&bulan=' . $selectedMonth);
                }

                UserModel::updateMonthlyBudget($pdo, $userId, $parsed['value']);
                $detail = $parsed['value'] !== null
                    ? 'Mengatur target total budget bulanan menjadi ' . rupiah($parsed['value'])
                    : 'Menghapus target total budget bulanan';
                HistoryModel::log($pdo, $userId, null, null, 'ubah', $detail);

                set_flash('Target total budget bulanan berhasil disimpan.', 'success');
                redirect('index.php?page=budgets&bulan=' . $selectedMonth);
            }

            if ($action === 'save_categories') {
                $rawMap = $_POST['budget_kategori'] ?? [];
                if (!is_array($rawMap)) {
                    set_flash('Format data budget kategori tidak valid.', 'danger');
                    redirect('index.php?page=budgets&bulan=' . $selectedMonth);
                }

                $userCategories = CategoryModel::getAllByUser($pdo, $userId);
                $validIds = [];
                foreach ($userCategories as $cat) {
                    $validIds[(int)$cat['id_kategori']] = (string)$cat['nama_kategori'];
                }

                $updates = [];
                foreach ($rawMap as $catIdRaw => $valRaw) {
                    $catId = (int)$catIdRaw;
                    if (!isset($validIds[$catId])) {
                        continue;
                    }
                    $parsed = parse_optional_budget($valRaw);
                    if (!$parsed['valid']) {
                        set_flash('Budget untuk kategori "' . $validIds[$catId] . '" tidak valid (harus angka >= 0).', 'danger');
                        redirect('index.php?page=budgets&bulan=' . $selectedMonth);
                    }
                    $updates[$catId] = $parsed['value'];
                }

                try {
                    $pdo->beginTransaction();
                    foreach ($updates as $catId => $limitVal) {
                        CategoryModel::updateBudgetLimit($pdo, $catId, $userId, $limitVal);
                    }
                    HistoryModel::log($pdo, $userId, null, null, 'ubah', 'Memperbarui batas budget bulanan per kategori');
                    $pdo->commit();
                    set_flash('Budget bulanan per kategori berhasil disimpan.', 'success');
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    set_flash('Gagal menyimpan budget kategori.', 'danger');
                }
                redirect('index.php?page=budgets&bulan=' . $selectedMonth);
            }
        }

        $overview = BudgetModel::getMonthlyOverview($pdo, $userId, $selectedMonth);

        render_view('budgets/index', [
            'page' => 'budgets',
            'pageTitle' => 'Budget Bulanan - FinanceNote',
            'budgetAlert' => BudgetModel::getCurrentAlertSummary($pdo, $userId),
            'selectedMonth' => $selectedMonth,
            'overview' => $overview,
        ]);
    }
}
