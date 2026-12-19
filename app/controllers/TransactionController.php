<?php
declare(strict_types=1);

require_once APP_PATH . '/models/TransactionModel.php';
require_once APP_PATH . '/models/CategoryModel.php';
require_once APP_PATH . '/models/BudgetModel.php';
require_once APP_PATH . '/models/HistoryModel.php';

class TransactionController {
    private static function readFilters(): array {
        $q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
        $periode = (string)($_GET['periode'] ?? 'semua');
        if (!in_array($periode, ['semua', 'harian', 'mingguan', 'bulanan'], true)) {
            $periode = 'semua';
        }
        $jenisFilter = (string)($_GET['jenis_filter'] ?? 'semua');
        if (!in_array($jenisFilter, ['semua', 'pemasukan', 'pengeluaran'], true)) {
            $jenisFilter = 'semua';
        }
        $kategoriFilter = filter_input(INPUT_GET, 'kategori_filter', FILTER_VALIDATE_INT) ?: 0;
        if ($kategoriFilter < 0) {
            $kategoriFilter = 0;
        }
        $tanggalAcuan = (string)($_GET['tanggal_acuan'] ?? date('Y-m-d'));
        if (!is_valid_date($tanggalAcuan)) {
            $tanggalAcuan = date('Y-m-d');
        }
        $bulanAcuan = (string)($_GET['bulan_acuan'] ?? date('Y-m'));
        if (!is_valid_month($bulanAcuan)) {
            $bulanAcuan = date('Y-m');
        }

        if ($periode === 'harian') {
            $periodLabel = 'Harian (' . $tanggalAcuan . ')';
        } elseif ($periode === 'mingguan') {
            $weekStart = date('Y-m-d', strtotime($tanggalAcuan . ' -6 days'));
            $periodLabel = "Mingguan ({$weekStart} s.d. {$tanggalAcuan})";
        } elseif ($periode === 'bulanan') {
            $periodLabel = 'Bulanan (' . format_month_id($bulanAcuan) . ')';
        } else {
            $periodLabel = 'Semua waktu';
        }

        return [
            'q' => $q,
            'periode' => $periode,
            'jenis_filter' => $jenisFilter,
            'kategori_filter' => $kategoriFilter,
            'tanggal_acuan' => $tanggalAcuan,
            'bulan_acuan' => $bulanAcuan,
            'period_label' => $periodLabel,
            'has_active_filter' => ($q !== '' || $periode !== 'semua' || $jenisFilter !== 'semua' || $kategoriFilter > 0),
        ];
    }

    private static function exportCsv(array $transactions, string $periode): never {
        $filename = 'financenote_transaksi_' . $periode . '_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Tanggal', 'Keterangan', 'Kategori', 'Jenis', 'Nominal (Rp)']);

        foreach ($transactions as $t) {
            fputcsv($out, [
                csv_safe_cell((string)$t['tanggal']),
                csv_safe_cell((string)($t['keterangan'] ?: '-')),
                csv_safe_cell((string)$t['nama_kategori']),
                csv_safe_cell(ucfirst((string)$t['jenis'])),
                number_format((float)$t['nominal'], 2, '.', ''),
            ]);
        }

        fclose($out);
        exit;
    }

    public static function index(PDO $pdo): void {
        $userId = (int)$_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = (string)($_POST['action'] ?? '');

            if ($action === 'save') {
                if (($_POST['id_kategori'] ?? '') === '__add_new__') {
                    redirect('index.php?page=categories&focus=1');
                }

                $id = (int)($_POST['id_transaksi'] ?? 0);
                $categoryId = (int)($_POST['id_kategori'] ?? 0);
                $type = (string)($_POST['jenis'] ?? '');
                $amount = filter_var($_POST['nominal'] ?? '', FILTER_VALIDATE_FLOAT);
                $date = (string)($_POST['tanggal'] ?? '');
                $note = trim((string)($_POST['keterangan'] ?? ''));

                $cat = CategoryModel::findById($pdo, $categoryId, $userId);
                if (!$cat || !in_array($type, ['pemasukan', 'pengeluaran'], true) ||
                    $amount === false || $amount <= 0 || !is_valid_date($date) || mb_strlen($note) > 200) {
                    set_flash('Data transaksi belum valid.', 'danger');
                    redirect('index.php?page=transactions');
                }

                try {
                    if ($id > 0) {
                        if (!TransactionModel::findById($pdo, $id, $userId)) {
                            set_flash('Transaksi tidak ditemukan.', 'danger');
                            redirect('index.php?page=transactions');
                        }
                        TransactionModel::update($pdo, $id, $userId, $categoryId, $type, (float)$amount, $date, $note);
                        HistoryModel::log($pdo, $userId, $categoryId, $id, 'ubah', 'Mengubah transaksi ' . $type . ' sebesar ' . rupiah($amount));
                        $baseMsg = 'Transaksi berhasil diperbarui.';
                    } else {
                        $newId = TransactionModel::create($pdo, $userId, $categoryId, $type, (float)$amount, $date, $note);
                        HistoryModel::log($pdo, $userId, $categoryId, $newId, 'tambah', 'Menambahkan transaksi ' . $type . ' sebesar ' . rupiah($amount));
                        $baseMsg = 'Transaksi berhasil ditambahkan.';
                    }

                    if ($type === 'pengeluaran') {
                        $warning = BudgetModel::buildPostTransactionWarning($pdo, $userId, $categoryId, $date);
                        if ($warning !== null) {
                            set_flash($baseMsg . ' ' . $warning['message'], $warning['type']);
                        } else {
                            set_flash($baseMsg, 'success');
                        }
                    } else {
                        set_flash($baseMsg, 'success');
                    }
                } catch (PDOException $e) {
                    set_flash('Gagal menyimpan transaksi. Periksa data lalu coba lagi.', 'danger');
                }
                redirect('index.php?page=transactions');
            }

            if ($action === 'delete') {
                $id = (int)($_POST['id_transaksi'] ?? 0);
                $old = TransactionModel::findById($pdo, $id, $userId);
                if (!$old) {
                    set_flash('Transaksi tidak ditemukan.', 'danger');
                    redirect('index.php?page=transactions');
                }

                try {
                    $pdo->beginTransaction();
                    HistoryModel::log(
                        $pdo,
                        $userId,
                        (int)$old['id_kategori'],
                        $id,
                        'hapus',
                        'Menghapus transaksi ' . $old['jenis'] . ' sebesar ' . rupiah($old['nominal'])
                    );
                    TransactionModel::delete($pdo, $id, $userId);
                    $pdo->commit();
                    set_flash('Transaksi berhasil dihapus.', 'success');
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    set_flash('Gagal menghapus transaksi.', 'danger');
                }
                redirect('index.php?page=transactions');
            }
        }

        $edit = null;
        if (isset($_GET['edit'])) {
            $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
            if (!$editId || $editId <= 0) {
                set_flash('ID transaksi tidak valid.', 'danger');
                redirect('index.php?page=transactions');
            }
            $edit = TransactionModel::findById($pdo, $editId, $userId);
            if (!$edit) {
                set_flash('Transaksi tidak ditemukan.', 'danger');
                redirect('index.php?page=transactions');
            }
        }

        $filters = self::readFilters();
        $transactions = TransactionModel::getFiltered($pdo, $userId, $filters);

        if (($_GET['export'] ?? '') === 'csv') {
            self::exportCsv($transactions, $filters['periode']);
        }

        $currentMonth = date('Y-m');
        $categories = CategoryModel::getAllWithStats($pdo, $userId, $currentMonth);
        $currentBudget = BudgetModel::getMonthlyOverview($pdo, $userId, $currentMonth);

        $filteredSummary = ['pemasukan' => 0.0, 'pengeluaran' => 0.0, 'selisih' => 0.0];
        foreach ($transactions as $row) {
            if ($row['jenis'] === 'pemasukan') {
                $filteredSummary['pemasukan'] += (float)$row['nominal'];
            } else {
                $filteredSummary['pengeluaran'] += (float)$row['nominal'];
            }
        }
        $filteredSummary['selisih'] = $filteredSummary['pemasukan'] - $filteredSummary['pengeluaran'];

        render_view('transactions/index', [
            'page' => 'transactions',
            'pageTitle' => 'Transaksi - FinanceNote',
            'budgetAlert' => BudgetModel::getCurrentAlertSummary($pdo, $userId),
            'currentBudget' => $currentBudget,
            'edit' => $edit,
            'categories' => $categories,
            'transactions' => $transactions,
            'q' => $filters['q'],
            'periode' => $filters['periode'],
            'jenisFilter' => $filters['jenis_filter'],
            'kategoriFilter' => $filters['kategori_filter'],
            'tanggalAcuan' => $filters['tanggal_acuan'],
            'bulanAcuan' => $filters['bulan_acuan'],
            'periodLabel' => $filters['period_label'],
            'hasActiveFilter' => $filters['has_active_filter'],
            'filteredSummary' => $filteredSummary,
        ]);
    }
}
