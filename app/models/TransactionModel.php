<?php
declare(strict_types=1);

class TransactionModel {
    public static function getAllTimeTotals(PDO $pdo, int $userId): array {
        $stmt = $pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE 0 END), 0) AS pemasukan,
                COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal ELSE 0 END), 0) AS pengeluaran
             FROM transaksi
             WHERE id_user = ?"
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch() ?: ['pemasukan' => 0, 'pengeluaran' => 0];
        $pemasukan = (float)$row['pemasukan'];
        $pengeluaran = (float)$row['pengeluaran'];

        return [
            'pemasukan' => $pemasukan,
            'pengeluaran' => $pengeluaran,
            'saldo' => $pemasukan - $pengeluaran,
        ];
    }

    public static function getMonthTotals(PDO $pdo, int $userId, string $yearMonth): array {
        $monthStart = is_valid_month($yearMonth) ? $yearMonth . '-01' : date('Y-m-01');
        $monthEnd = date('Y-m-t', strtotime($monthStart));

        $stmt = $pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE 0 END), 0) AS pemasukan,
                COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal ELSE 0 END), 0) AS pengeluaran,
                COUNT(*) AS jumlah_transaksi
             FROM transaksi
             WHERE id_user = ? AND tanggal BETWEEN ? AND ?"
        );
        $stmt->execute([$userId, $monthStart, $monthEnd]);
        $row = $stmt->fetch() ?: ['pemasukan' => 0, 'pengeluaran' => 0, 'jumlah_transaksi' => 0];
        $pemasukan = (float)$row['pemasukan'];
        $pengeluaran = (float)$row['pengeluaran'];

        return [
            'pemasukan' => $pemasukan,
            'pengeluaran' => $pengeluaran,
            'selisih' => $pemasukan - $pengeluaran,
            'jumlah_transaksi' => (int)$row['jumlah_transaksi'],
        ];
    }

    public static function getRecentByUser(PDO $pdo, int $userId, int $limit = 6): array {
        $safeLimit = max(1, min(50, $limit));
        $stmt = $pdo->prepare(
            "SELECT t.*, k.nama_kategori
             FROM transaksi t
             JOIN kategori k ON t.id_kategori = k.id_kategori
             WHERE t.id_user = ?
             ORDER BY t.tanggal DESC, t.id_transaksi DESC
             LIMIT {$safeLimit}"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function getFiltered(PDO $pdo, int $userId, array $filters): array {
        $where = ['t.id_user = ?'];
        $params = [$userId];

        $periode = $filters['periode'] ?? 'semua';
        $tanggalAcuan = $filters['tanggal_acuan'] ?? date('Y-m-d');
        $bulanAcuan = $filters['bulan_acuan'] ?? date('Y-m');
        $jenisFilter = $filters['jenis_filter'] ?? 'semua';
        $kategoriFilter = (int)($filters['kategori_filter'] ?? 0);
        $q = trim((string)($filters['q'] ?? ''));

        if ($periode === 'harian') {
            $where[] = 't.tanggal = ?';
            $params[] = $tanggalAcuan;
        } elseif ($periode === 'mingguan') {
            $weekStart = date('Y-m-d', strtotime($tanggalAcuan . ' -6 days'));
            $where[] = 't.tanggal BETWEEN ? AND ?';
            $params[] = $weekStart;
            $params[] = $tanggalAcuan;
        } elseif ($periode === 'bulanan') {
            $monthStart = $bulanAcuan . '-01';
            $monthEnd = date('Y-m-t', strtotime($monthStart));
            $where[] = 't.tanggal BETWEEN ? AND ?';
            $params[] = $monthStart;
            $params[] = $monthEnd;
        }

        if ($jenisFilter !== 'semua' && in_array($jenisFilter, ['pemasukan', 'pengeluaran'], true)) {
            $where[] = 't.jenis = ?';
            $params[] = $jenisFilter;
        }

        if ($kategoriFilter > 0) {
            $where[] = 't.id_kategori = ?';
            $params[] = $kategoriFilter;
        }

        if ($q !== '') {
            $where[] = '(t.keterangan LIKE ? OR k.nama_kategori LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $sql = 'SELECT t.*, k.nama_kategori
                FROM transaksi t
                JOIN kategori k ON t.id_kategori = k.id_kategori
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY t.tanggal DESC, t.id_transaksi DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(PDO $pdo, int $txId, int $userId): ?array {
        $stmt = $pdo->prepare('SELECT * FROM transaksi WHERE id_transaksi = ? AND id_user = ? LIMIT 1');
        $stmt->execute([$txId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(
        PDO $pdo,
        int $userId,
        int $categoryId,
        string $type,
        float $amount,
        string $date,
        string $note
    ): int {
        $stmt = $pdo->prepare(
            'INSERT INTO transaksi (id_user, id_kategori, jenis, nominal, tanggal, keterangan)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $categoryId, $type, $amount, $date, $note]);
        return (int)$pdo->lastInsertId();
    }

    public static function update(
        PDO $pdo,
        int $txId,
        int $userId,
        int $categoryId,
        string $type,
        float $amount,
        string $date,
        string $note
    ): void {
        $stmt = $pdo->prepare(
            'UPDATE transaksi
             SET id_kategori = ?, jenis = ?, nominal = ?, tanggal = ?, keterangan = ?
             WHERE id_transaksi = ? AND id_user = ?'
        );
        $stmt->execute([$categoryId, $type, $amount, $date, $note, $txId, $userId]);
    }

    public static function delete(PDO $pdo, int $txId, int $userId): void {
        $stmt = $pdo->prepare('DELETE FROM transaksi WHERE id_transaksi = ? AND id_user = ?');
        $stmt->execute([$txId, $userId]);
    }

    public static function getCategoryComparison(PDO $pdo, int $userId, string $selectedMonth, string $prevMonth): array {
        $selStart = is_valid_month($selectedMonth) ? $selectedMonth . '-01' : date('Y-m-01');
        $selEnd = date('Y-m-t', strtotime($selStart));
        $prevStart = is_valid_month($prevMonth) ? $prevMonth . '-01' : date('Y-m-01', strtotime('-1 month'));
        $prevEnd = date('Y-m-t', strtotime($prevStart));

        $stmt = $pdo->prepare(
            "SELECT
                k.id_kategori,
                k.nama_kategori,
                k.batas_anggaran,
                COALESCE(SUM(CASE WHEN t.jenis = 'pengeluaran' AND t.tanggal BETWEEN ? AND ? THEN t.nominal ELSE 0 END), 0) AS expense_curr,
                COALESCE(SUM(CASE WHEN t.jenis = 'pengeluaran' AND t.tanggal BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS expense_count,
                COALESCE(SUM(CASE WHEN t.jenis = 'pengeluaran' AND t.tanggal BETWEEN ? AND ? THEN t.nominal ELSE 0 END), 0) AS expense_prev,
                COALESCE(SUM(CASE WHEN t.jenis = 'pemasukan' AND t.tanggal BETWEEN ? AND ? THEN t.nominal ELSE 0 END), 0) AS income_curr,
                COALESCE(SUM(CASE WHEN t.jenis = 'pemasukan' AND t.tanggal BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS income_count
             FROM kategori k
             LEFT JOIN transaksi t ON t.id_kategori = k.id_kategori AND t.id_user = k.id_user
             WHERE k.id_user = ?
             GROUP BY k.id_kategori, k.nama_kategori, k.batas_anggaran"
        );
        $stmt->execute([
            $selStart, $selEnd,
            $selStart, $selEnd,
            $prevStart, $prevEnd,
            $selStart, $selEnd,
            $selStart, $selEnd,
            $userId,
        ]);
        $rows = $stmt->fetchAll();

        $totalExpense = 0.0;
        $totalExpensePrev = 0.0;
        $totalIncome = 0.0;
        $expenseItems = [];
        $incomeItems = [];

        foreach ($rows as $r) {
            $expCurr = (float)$r['expense_curr'];
            $expPrev = (float)$r['expense_prev'];
            $incCurr = (float)$r['income_curr'];
            $budget = $r['batas_anggaran'] !== null ? (float)$r['batas_anggaran'] : null;

            $totalExpense += $expCurr;
            $totalExpensePrev += $expPrev;
            $totalIncome += $incCurr;

            if ($expCurr > 0) {
                $trendStatus = 'flat';
                $trendPct = 0.0;
                if ($expPrev <= 0.0) {
                    $trendStatus = 'new';
                } elseif ($expCurr > $expPrev) {
                    $trendStatus = 'up';
                    $trendPct = (($expCurr - $expPrev) / $expPrev) * 100;
                } elseif ($expCurr < $expPrev) {
                    $trendStatus = 'down';
                    $trendPct = (($expPrev - $expCurr) / $expPrev) * 100;
                }

                $budgetPct = ($budget !== null && $budget > 0) ? ($expCurr / $budget) * 100 : null;
                $budgetStatus = 'none';
                if ($budgetPct !== null) {
                    if ($budgetPct > 100.0) {
                        $budgetStatus = 'over';
                    } elseif ($budgetPct >= 80.0) {
                        $budgetStatus = 'warning';
                    } else {
                        $budgetStatus = 'ok';
                    }
                }

                $expenseItems[] = [
                    'id_kategori' => (int)$r['id_kategori'],
                    'nama_kategori' => (string)$r['nama_kategori'],
                    'nominal' => $expCurr,
                    'nominal_prev' => $expPrev,
                    'jumlah_transaksi' => (int)$r['expense_count'],
                    'batas_anggaran' => $budget,
                    'budget_pct' => $budgetPct,
                    'budget_status' => $budgetStatus,
                    'trend_status' => $trendStatus,
                    'trend_pct' => $trendPct,
                ];
            }

            if ($incCurr > 0) {
                $incomeItems[] = [
                    'id_kategori' => (int)$r['id_kategori'],
                    'nama_kategori' => (string)$r['nama_kategori'],
                    'nominal' => $incCurr,
                    'jumlah_transaksi' => (int)$r['income_count'],
                ];
            }
        }

        usort($expenseItems, static fn(array $a, array $b): int => $b['nominal'] <=> $a['nominal']);
        usort($incomeItems, static fn(array $a, array $b): int => $b['nominal'] <=> $a['nominal']);

        foreach ($expenseItems as &$item) {
            $item['share_pct'] = $totalExpense > 0 ? ($item['nominal'] / $totalExpense) * 100 : 0.0;
        }
        unset($item);

        foreach ($incomeItems as &$item) {
            $item['share_pct'] = $totalIncome > 0 ? ($item['nominal'] / $totalIncome) * 100 : 0.0;
        }
        unset($item);

        return [
            'expense_items' => $expenseItems,
            'income_items' => $incomeItems,
            'total_expense' => $totalExpense,
            'total_expense_prev' => $totalExpensePrev,
            'total_income' => $totalIncome,
            'top_expense_category' => $expenseItems[0] ?? null,
        ];
    }

    public static function getLastSixMonthsSummary(PDO $pdo, int $userId): array {
        $startDate = date('Y-m-01', strtotime('-5 months'));
        $stmt = $pdo->prepare(
            "SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
                    COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE 0 END), 0) AS pemasukan,
                    COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal ELSE 0 END), 0) AS pengeluaran
             FROM transaksi
             WHERE id_user = ? AND tanggal >= ?
             GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
             ORDER BY bulan ASC"
        );
        $stmt->execute([$userId, $startDate]);
        $rows = $stmt->fetchAll();

        if (!$rows) {
            return [];
        }

        $indexed = [];
        foreach ($rows as $r) {
            $indexed[$r['bulan']] = [
                'pemasukan' => (float)$r['pemasukan'],
                'pengeluaran' => (float)$r['pengeluaran'],
            ];
        }

        $series = [];
        $hasAnyValue = false;
        for ($i = 5; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-{$i} months"));
            $inc = $indexed[$ym]['pemasukan'] ?? 0.0;
            $exp = $indexed[$ym]['pengeluaran'] ?? 0.0;
            if ($inc > 0 || $exp > 0) {
                $hasAnyValue = true;
            }
            $series[] = [
                'bulan' => $ym,
                'label' => format_month_id($ym),
                'pemasukan' => $inc,
                'pengeluaran' => $exp,
            ];
        }

        return $hasAnyValue ? $series : [];
    }
}
