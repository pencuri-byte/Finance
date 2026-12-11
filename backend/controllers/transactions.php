<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers.php';
require_login();

$userId = (int)$_SESSION['user_id'];

function is_valid_date(string $date): bool {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
        return false;
    }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int)($_POST['id_transaksi'] ?? 0);
        $categoryId = (int)($_POST['id_kategori'] ?? 0);
        $type = $_POST['jenis'] ?? '';
        $amount = filter_var($_POST['nominal'] ?? '', FILTER_VALIDATE_FLOAT);
        $date = $_POST['tanggal'] ?? '';
        $note = trim($_POST['keterangan'] ?? '');

        $cat = $pdo->prepare('SELECT id_kategori FROM kategori WHERE id_kategori = ? AND id_user = ?');
        $cat->execute([$categoryId, $userId]);

        if (!$cat->fetch() || !in_array($type, ['pemasukan', 'pengeluaran'], true) ||
            $amount === false || $amount <= 0 || !is_valid_date($date) ||
            mb_strlen($note) > 200) {
            $_SESSION['flash'] = 'Data transaksi belum valid.';
            redirect('index.php?page=transactions');
        }

        try {
            if ($id > 0) {
                $check = $pdo->prepare('SELECT id_transaksi FROM transaksi WHERE id_transaksi = ? AND id_user = ?');
                $check->execute([$id, $userId]);
                if (!$check->fetch()) {
                    $_SESSION['flash'] = 'Transaksi tidak ditemukan.';
                    redirect('index.php?page=transactions');
                }
                $stmt = $pdo->prepare(
                    'UPDATE transaksi SET id_kategori = ?, jenis = ?, nominal = ?, tanggal = ?, keterangan = ? WHERE id_transaksi = ? AND id_user = ?'
                );
                $stmt->execute([$categoryId, $type, $amount, $date, $note, $id, $userId]);
                log_activity($pdo, $userId, $categoryId, $id, 'ubah', 'Mengubah transaksi ' . $type . ' sebesar ' . rupiah($amount));
                $_SESSION['flash'] = 'Transaksi berhasil diperbarui.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO transaksi (id_user, id_kategori, jenis, nominal, tanggal, keterangan) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$userId, $categoryId, $type, $amount, $date, $note]);
                $newId = (int)$pdo->lastInsertId();
                log_activity($pdo, $userId, $categoryId, $newId, 'tambah', 'Menambahkan transaksi ' . $type . ' sebesar ' . rupiah($amount));
                $_SESSION['flash'] = 'Transaksi berhasil ditambahkan.';
            }
        } catch (PDOException $e) {
            $_SESSION['flash'] = 'Gagal menyimpan transaksi. Periksa data lalu coba lagi.';
        }
        redirect('index.php?page=transactions');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id_transaksi'] ?? 0);
        $stmt = $pdo->prepare('SELECT id_kategori, jenis, nominal FROM transaksi WHERE id_transaksi = ? AND id_user = ?');
        $stmt->execute([$id, $userId]);
        $old = $stmt->fetch();

        if (!$old) {
            $_SESSION['flash'] = 'Transaksi tidak ditemukan.';
            redirect('index.php?page=transactions');
        }

        try {
            $pdo->beginTransaction();
            log_activity(
                $pdo,
                $userId,
                (int)$old['id_kategori'],
                $id,
                'hapus',
                'Menghapus transaksi ' . $old['jenis'] . ' sebesar ' . rupiah($old['nominal'])
            );
            $del = $pdo->prepare('DELETE FROM transaksi WHERE id_transaksi = ? AND id_user = ?');
            $del->execute([$id, $userId]);
            $pdo->commit();
            $_SESSION['flash'] = 'Transaksi berhasil dihapus.';
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['flash'] = 'Gagal menghapus transaksi.';
        }
        redirect('index.php?page=transactions');
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if (!$editId || $editId <= 0) {
        $_SESSION['flash'] = 'ID transaksi tidak valid.';
        redirect('index.php?page=transactions');
    }
    $stmt = $pdo->prepare('SELECT * FROM transaksi WHERE id_transaksi = ? AND id_user = ?');
    $stmt->execute([$editId, $userId]);
    $edit = $stmt->fetch() ?: null;
    if (!$edit) {
        $_SESSION['flash'] = 'Transaksi tidak ditemukan.';
        redirect('index.php?page=transactions');
    }
}

$categoriesStmt = $pdo->prepare('SELECT * FROM kategori WHERE id_user = ? ORDER BY nama_kategori');
$categoriesStmt->execute([$userId]);
$categories = $categoriesStmt->fetchAll();

$listStmt = $pdo->prepare(
    'SELECT t.*, k.nama_kategori FROM transaksi t JOIN kategori k ON t.id_kategori = k.id_kategori WHERE t.id_user = ? ORDER BY t.tanggal DESC, t.id_transaksi DESC'
);
$listStmt->execute([$userId]);
$transactions = $listStmt->fetchAll();
