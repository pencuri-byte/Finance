<?php
declare(strict_types=1);

require_once APP_PATH . '/models/CategoryModel.php';
require_once APP_PATH . '/models/BudgetModel.php';
require_once APP_PATH . '/models/HistoryModel.php';

class CategoryController {
    public static function index(PDO $pdo): void {
        $userId = (int)$_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = (string)($_POST['action'] ?? 'save');

            if ($action === 'delete') {
                $id = (int)($_POST['id_kategori'] ?? 0);
                if (!CategoryModel::findById($pdo, $id, $userId)) {
                    set_flash('Kategori tidak ditemukan.', 'danger');
                } else {
                    try {
                        CategoryModel::delete($pdo, $id, $userId);
                        set_flash('Kategori berhasil dihapus.', 'success');
                    } catch (PDOException $e) {
                        set_flash('Kategori tidak bisa dihapus karena masih digunakan transaksi.', 'warning');
                    }
                }
                redirect('index.php?page=categories');
            }

            $id = (int)($_POST['id_kategori'] ?? 0);
            $name = trim((string)($_POST['nama_kategori'] ?? ''));
            $budgetParsed = parse_optional_budget($_POST['batas_anggaran'] ?? '');

            if ($name === '' || mb_strlen($name) > 50) {
                set_flash('Nama kategori wajib diisi (maksimal 50 karakter).', 'danger');
                redirect($id > 0 ? 'index.php?page=categories&edit=' . $id : 'index.php?page=categories');
            }
            if (!$budgetParsed['valid']) {
                set_flash('Nominal budget kategori tidak valid (isi angka >= 0).', 'danger');
                redirect($id > 0 ? 'index.php?page=categories&edit=' . $id : 'index.php?page=categories');
            }

            $budgetLimit = $budgetParsed['value'];

            try {
                if ($id > 0) {
                    $old = CategoryModel::findById($pdo, $id, $userId);
                    if (!$old) {
                        set_flash('Kategori tidak ditemukan.', 'danger');
                        redirect('index.php?page=categories');
                    }
                    CategoryModel::update($pdo, $id, $userId, $name, $budgetLimit);
                    $budgetText = $budgetLimit !== null ? ' (budget ' . rupiah($budgetLimit) . '/bln)' : '';
                    HistoryModel::log(
                        $pdo,
                        $userId,
                        $id,
                        null,
                        'ubah',
                        'Mengubah kategori ' . $old['nama_kategori'] . ' menjadi ' . $name . $budgetText
                    );
                    set_flash('Kategori berhasil diperbarui.', 'success');
                } else {
                    $newId = CategoryModel::create($pdo, $userId, $name, $budgetLimit);
                    $budgetText = $budgetLimit !== null ? ' (budget ' . rupiah($budgetLimit) . '/bln)' : '';
                    HistoryModel::log($pdo, $userId, $newId, null, 'tambah_kategori', 'Menambahkan kategori ' . $name . $budgetText);
                    set_flash('Kategori berhasil ditambahkan.', 'success');
                }
            } catch (PDOException $e) {
                set_flash('Kategori sudah ada atau tidak valid.', 'danger');
                if ($id > 0) {
                    redirect('index.php?page=categories&edit=' . $id);
                }
            }
            redirect('index.php?page=categories');
        }

        $editCategory = null;
        if (isset($_GET['edit'])) {
            $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
            if (!$editId || $editId <= 0) {
                set_flash('ID kategori tidak valid.', 'danger');
                redirect('index.php?page=categories');
            }
            $editCategory = CategoryModel::findById($pdo, $editId, $userId);
            if (!$editCategory) {
                set_flash('Kategori tidak ditemukan.', 'danger');
                redirect('index.php?page=categories');
            }
        }

        $categories = CategoryModel::getAllWithStats($pdo, $userId, date('Y-m'));

        render_view('categories/index', [
            'page' => 'categories',
            'pageTitle' => 'Kategori - FinanceNote',
            'budgetAlert' => BudgetModel::getCurrentAlertSummary($pdo, $userId),
            'editCategory' => $editCategory,
            'categories' => $categories,
        ]);
    }
}
