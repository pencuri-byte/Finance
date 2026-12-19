<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers.php';
require_login();
sync_user_session($pdo);

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete') {
        $id = (int)($_POST['id_kategori'] ?? 0);
        $check = $pdo->prepare('SELECT id_kategori FROM kategori WHERE id_kategori = ? AND id_user = ?');
        $check->execute([$id, $userId]);

        if (!$check->fetch()) {
            $_SESSION['flash'] = 'Kategori tidak ditemukan.';
        } else {
            try {
                $del = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ? AND id_user = ?');
                $del->execute([$id, $userId]);
                $_SESSION['flash'] = 'Kategori berhasil dihapus.';
            } catch (PDOException $e) {
                $_SESSION['flash'] = 'Kategori tidak bisa dihapus karena masih digunakan transaksi.';
            }
        }
        redirect('index.php?page=categories');
    }

    $id = (int)($_POST['id_kategori'] ?? 0);
    $name = trim($_POST['nama_kategori'] ?? '');

    if ($name === '' || mb_strlen($name) > 50) {
        $_SESSION['flash'] = 'Nama kategori wajib diisi (maksimal 50 karakter).';
        redirect($id > 0 ? 'index.php?page=categories&edit=' . $id : 'index.php?page=categories');
    }

    try {
        if ($id > 0) {
            $check = $pdo->prepare('SELECT id_kategori, nama_kategori FROM kategori WHERE id_kategori = ? AND id_user = ?');
            $check->execute([$id, $userId]);
            $old = $check->fetch();

            if (!$old) {
                $_SESSION['flash'] = 'Kategori tidak ditemukan.';
                redirect('index.php?page=categories');
            }

            $stmt = $pdo->prepare('UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ? AND id_user = ?');
            $stmt->execute([$name, $id, $userId]);
            log_activity(
                $pdo,
                $userId,
                $id,
                null,
                'ubah',
                'Mengubah kategori ' . $old['nama_kategori'] . ' menjadi ' . $name
            );
            $_SESSION['flash'] = 'Kategori berhasil diperbarui.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO kategori (id_user, nama_kategori) VALUES (?, ?)');
            $stmt->execute([$userId, $name]);
            log_activity($pdo, $userId, (int)$pdo->lastInsertId(), null, 'tambah_kategori', 'Menambahkan kategori ' . $name);
            $_SESSION['flash'] = 'Kategori berhasil ditambahkan.';
        }
    } catch (PDOException $e) {
        $_SESSION['flash'] = 'Kategori sudah ada atau tidak valid.';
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
        $_SESSION['flash'] = 'ID kategori tidak valid.';
        redirect('index.php?page=categories');
    }
    $stmt = $pdo->prepare('SELECT * FROM kategori WHERE id_kategori = ? AND id_user = ?');
    $stmt->execute([$editId, $userId]);
    $editCategory = $stmt->fetch() ?: null;
    if (!$editCategory) {
        $_SESSION['flash'] = 'Kategori tidak ditemukan.';
        redirect('index.php?page=categories');
    }
}

$stmt = $pdo->prepare(
    'SELECT k.*, (SELECT COUNT(*) FROM transaksi t WHERE t.id_kategori = k.id_kategori) AS jumlah_transaksi
     FROM kategori k
     WHERE k.id_user = ?
     ORDER BY k.nama_kategori'
);
$stmt->execute([$userId]);
$categories = $stmt->fetchAll();
