<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers.php';
require_login();

$userId = (int)$_SESSION['user_id'];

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

        $cat = $pdo->prepare('SELECT id_kategori FROM kategori WHERE id_kategori=? AND id_user=?');
        $cat->execute([$categoryId, $userId]);

        if (!$cat->fetch() || !in_array($type, ['pemasukan','pengeluaran'], true) ||
            $amount === false || $amount <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
            strlen($note) > 200) {
            $_SESSION['flash'] = 'Data transaksi belum valid.';
            redirect('index.php?page=transactions');
        }

        if ($id > 0) {
            $check = $pdo->prepare('SELECT id_transaksi FROM transaksi WHERE id_transaksi=? AND id_user=?');
            $check->execute([$id, $userId]);
            if (!$check->fetch()) {
                $_SESSION['flash'] = 'Transaksi tidak ditemukan.';
                redirect('index.php?page=transactions');
            }
            $stmt = $pdo->prepare('UPDATE transaksi SET id_kategori=?, jenis=?, nominal=?, tanggal=?, keterangan=? WHERE id_transaksi=? AND id_user=?');
            $stmt->execute([$categoryId, $type, $amount, $date, $note, $id, $userId]);
            log_activity($pdo, $userId, $categoryId, $id, 'ubah', 'Mengubah transaksi ' . $type . ' sebesar ' . rupiah($amount));
            $_SESSION['flash'] = 'Transaksi berhasil diperbarui.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO transaksi (id_user,id_kategori,jenis,nominal,tanggal,keterangan) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$userId, $categoryId, $type, $amount, $date, $note]);
            $newId = (int)$pdo->lastInsertId();
            log_activity($pdo, $userId, $categoryId, $newId, 'tambah', 'Menambahkan transaksi ' . $type . ' sebesar ' . rupiah($amount));
            $_SESSION['flash'] = 'Transaksi berhasil ditambahkan.';
        }
        redirect('index.php?page=transactions');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id_transaksi'] ?? 0);
        $stmt = $pdo->prepare('SELECT id_kategori, jenis, nominal FROM transaksi WHERE id_transaksi=? AND id_user=?');
        $stmt->execute([$id, $userId]);
        $old = $stmt->fetch();
        if ($old) {
            log_activity($pdo, $userId, (int)$old['id_kategori'], $id, 'hapus',
                'Menghapus transaksi ' . $old['jenis'] . ' sebesar ' . rupiah($old['nominal']));
            $del = $pdo->prepare('DELETE FROM transaksi WHERE id_transaksi=? AND id_user=?');
            $del->execute([$id, $userId]);
            $_SESSION['flash'] = 'Transaksi berhasil dihapus.';
        }
        redirect('index.php?page=transactions');
    }
}

$edit = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM transaksi WHERE id_transaksi=? AND id_user=?');
    $stmt->execute([(int)$_GET['edit'], $userId]);
    $edit = $stmt->fetch() ?: null;
}
$categories = $pdo->prepare('SELECT * FROM kategori WHERE id_user=? ORDER BY nama_kategori');
$categories->execute([$userId]);
$categories = $categories->fetchAll();

$list = $pdo->prepare('SELECT t.*, k.nama_kategori FROM transaksi t JOIN kategori k ON t.id_kategori=k.id_kategori WHERE t.id_user=? ORDER BY t.tanggal DESC, t.id_transaksi DESC');
$list->execute([$userId]);
$transactions = $list->fetchAll();
