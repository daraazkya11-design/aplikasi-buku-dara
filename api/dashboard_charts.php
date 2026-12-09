<?php
/**
 * API JSON Data Grafik Dashboard PinkBook Store
 * Mengambil data asli transaksi dan detail_transaksi dari MySQL berdasarkan filter periode.
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

$period = $_GET['period'] ?? 'year';
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');

$allowedPeriods = ['today', 'week', 'month', 'year', 'custom'];
if (!in_array($period, $allowedPeriods, true)) {
    $period = 'year';
}

$today = date('Y-m-d');
$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Tentukan rentang tanggal filter
switch ($period) {
    case 'today':
        $from = $today . ' 00:00:00';
        $to = $today . ' 23:59:59';
        $periodLabel = 'Hari Ini (' . format_tanggal($today) . ')';
        break;
    case 'week':
        $weekStart = date('Y-m-d', strtotime('-6 days'));
        $from = $weekStart . ' 00:00:00';
        $to = $today . ' 23:59:59';
        $periodLabel = 'Minggu Ini (' . format_tanggal($weekStart) . ' - ' . format_tanggal($today) . ')';
        break;
    case 'month':
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $from = $monthStart . ' 00:00:00';
        $to = $monthEnd . ' 23:59:59';
        $periodLabel = 'Bulan Ini (' . $namaBulan[(int) date('n')] . ' ' . date('Y') . ')';
        break;
    case 'custom':
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = $today;
        }
        if ($startDate > $endDate) {
            $tmp = $startDate;
            $startDate = $endDate;
            $endDate = $tmp;
        }
        $from = $startDate . ' 00:00:00';
        $to = $endDate . ' 23:59:59';
        $periodLabel = 'Periode ' . format_tanggal($startDate) . ' - ' . format_tanggal($endDate);
        break;
    case 'year':
    default:
        $year = date('Y');
        $from = $year . '-01-01 00:00:00';
        $to = $year . '-12-31 23:59:59';
        $periodLabel = 'Tahun Ini (' . $year . ')';
        break;
}

// 1. Data Tren & Perbandingan Penjualan
$labels = [];
$values = [];

if ($period === 'year') {
    $stmt = $pdo->prepare("
        SELECT MONTH(tanggal) AS bulan, COALESCE(SUM(total), 0) AS total_penjualan
        FROM transaksi
        WHERE status = 'selesai' AND tanggal BETWEEN ? AND ?
        GROUP BY MONTH(tanggal)
        ORDER BY bulan ASC
    ");
    $stmt->execute([$from, $to]);
    $rows = $stmt->fetchAll();

    $mapBulan = array_fill(1, 12, 0.0);
    foreach ($rows as $r) {
        $mapBulan[(int) $r['bulan']] = (float) $r['total_penjualan'];
    }

    foreach ($namaBulan as $num => $label) {
        $labels[] = $label;
        $values[] = $mapBulan[$num];
    }
} elseif ($period === 'today') {
    // Kelompokkan per rentang jam hari ini agar grafik garis menunjukkan pergerakan harian
    $stmt = $pdo->prepare("
        SELECT HOUR(tanggal) AS jam, COALESCE(SUM(total), 0) AS total_penjualan
        FROM transaksi
        WHERE status = 'selesai' AND tanggal BETWEEN ? AND ?
        GROUP BY HOUR(tanggal)
        ORDER BY jam ASC
    ");
    $stmt->execute([$from, $to]);
    $rows = $stmt->fetchAll();

    if (empty($rows)) {
        $labels = ['08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00'];
        $values = [0, 0, 0, 0, 0, 0, 0];
    } else {
        $mapJam = [];
        foreach ($rows as $r) {
            $mapJam[(int) $r['jam']] = (float) $r['total_penjualan'];
        }
        for ($h = 8; $h <= 21; $h++) {
            if (isset($mapJam[$h]) || ($h % 2 === 0)) {
                $labels[] = str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':00';
                $values[] = $mapJam[$h] ?? 0.0;
            }
        }
    }
} elseif ($period === 'week' || $period === 'month') {
    $stmt = $pdo->prepare("
        SELECT DATE(tanggal) AS tgl, COALESCE(SUM(total), 0) AS total_penjualan
        FROM transaksi
        WHERE status = 'selesai' AND tanggal BETWEEN ? AND ?
        GROUP BY DATE(tanggal)
        ORDER BY tgl ASC
    ");
    $stmt->execute([$from, $to]);
    $rows = $stmt->fetchAll();

    $mapTgl = [];
    foreach ($rows as $r) {
        $mapTgl[$r['tgl']] = (float) $r['total_penjualan'];
    }

    $cur = strtotime(substr($from, 0, 10));
    $endTs = strtotime(substr($to, 0, 10));
    while ($cur <= $endTs) {
        $d = date('Y-m-d', $cur);
        $labels[] = date('d/m', $cur);
        $values[] = $mapTgl[$d] ?? 0.0;
        $cur = strtotime('+1 day', $cur);
    }
} else {
    // Custom: jika <= 45 hari tampil per hari, jika lebih tampil per bulan (YYYY-MM)
    $diffDays = (int) floor((strtotime(substr($to, 0, 10)) - strtotime(substr($from, 0, 10))) / 86400);
    if ($diffDays <= 45) {
        $stmt = $pdo->prepare("
            SELECT DATE(tanggal) AS tgl, COALESCE(SUM(total), 0) AS total_penjualan
            FROM transaksi
            WHERE status = 'selesai' AND tanggal BETWEEN ? AND ?
            GROUP BY DATE(tanggal)
            ORDER BY tgl ASC
        ");
        $stmt->execute([$from, $to]);
        $rows = $stmt->fetchAll();

        $mapTgl = [];
        foreach ($rows as $r) {
            $mapTgl[$r['tgl']] = (float) $r['total_penjualan'];
        }

        $cur = strtotime(substr($from, 0, 10));
        $endTs = strtotime(substr($to, 0, 10));
        while ($cur <= $endTs) {
            $d = date('Y-m-d', $cur);
            $labels[] = date('d/m', $cur);
            $values[] = $mapTgl[$d] ?? 0.0;
            $cur = strtotime('+1 day', $cur);
        }
    } else {
        $stmt = $pdo->prepare("
            SELECT DATE_FORMAT(tanggal, '%Y-%m') AS ym, COALESCE(SUM(total), 0) AS total_penjualan
            FROM transaksi
            WHERE status = 'selesai' AND tanggal BETWEEN ? AND ?
            GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
            ORDER BY ym ASC
        ");
        $stmt->execute([$from, $to]);
        $rows = $stmt->fetchAll();

        $mapYm = [];
        foreach ($rows as $r) {
            $mapYm[$r['ym']] = (float) $r['total_penjualan'];
        }

        $cur = strtotime(date('Y-m-01', strtotime(substr($from, 0, 10))));
        $endYm = strtotime(date('Y-m-01', strtotime(substr($to, 0, 10))));
        while ($cur <= $endYm) {
            $ym = date('Y-m', $cur);
            $blnIdx = (int) date('n', $cur);
            $labels[] = $namaBulan[$blnIdx] . ' ' . date('Y', $cur);
            $values[] = $mapYm[$ym] ?? 0.0;
            $cur = strtotime('+1 month', $cur);
        }
    }
}

// 2. Grafik Batang "Perbandingan Penjualan Bulanan" (selalu membandingkan bulan pada tahun terkait atau rentang aktif)
$barYear = ($period === 'custom') ? substr($from, 0, 4) : date('Y');
$stmtBar = $pdo->prepare("
    SELECT MONTH(tanggal) AS bulan, COALESCE(SUM(total), 0) AS total_penjualan
    FROM transaksi
    WHERE status = 'selesai' AND tanggal BETWEEN ? AND ?
    GROUP BY MONTH(tanggal)
    ORDER BY bulan ASC
");
$stmtBar->execute([$from, $to]);
$barRows = $stmtBar->fetchAll();

$barLabels = [];
$barValues = [];
if ($period === 'year' || count($labels) <= 12) {
    $barLabels = $labels;
    $barValues = $values;
} else {
    // Jika rentang harian panjang (> 12 titik), bar chart tetap ringkas per bulan agar nyaman dibandingkan
    $mapBar = [];
    foreach ($barRows as $r) {
        $mapBar[(int) $r['bulan']] = (float) $r['total_penjualan'];
    }
    foreach ($namaBulan as $num => $nm) {
        if (isset($mapBar[$num])) {
            $barLabels[] = $nm;
            $barValues[] = $mapBar[$num];
        }
    }
    if (empty($barLabels)) {
        $barLabels = $labels;
        $barValues = $values;
    }
}

// 3. Pie Chart "Penjualan Berdasarkan Kategori Buku"
$stmtPie = $pdo->prepare("
    SELECT k.nama_kategori,
           COALESCE(SUM(dt.subtotal), 0) AS total_nominal,
           COALESCE(SUM(dt.jumlah), 0) AS total_qty
    FROM kategori k
    LEFT JOIN buku b ON b.id_kategori = k.id_kategori
    LEFT JOIN detail_transaksi dt ON dt.id_buku = b.id_buku
    LEFT JOIN transaksi t ON t.id_transaksi = dt.id_transaksi
        AND t.status = 'selesai'
        AND t.tanggal BETWEEN ? AND ?
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY total_nominal DESC, k.nama_kategori ASC
");
$stmtPie->execute([$from, $to]);
$pieRows = $stmtPie->fetchAll();

$pieLabels = [];
$pieValues = [];
$pieQtys = [];
foreach ($pieRows as $pr) {
    $nominal = (float) $pr['total_nominal'];
    $qty = (int) $pr['total_qty'];
    if ($nominal > 0 || $qty > 0) {
        $pieLabels[] = $pr['nama_kategori'];
        $pieValues[] = $nominal;
        $pieQtys[] = $qty;
    }
}

// Ringkasan periode terpilih
$stmtSummary = $pdo->prepare("
    SELECT COUNT(DISTINCT t.id_transaksi) AS total_transaksi,
           COALESCE(SUM(t.total), 0) AS total_pendapatan
    FROM transaksi t
    WHERE t.status = 'selesai' AND t.tanggal BETWEEN ? AND ?
");
$stmtSummary->execute([$from, $to]);
$sumRow = $stmtSummary->fetch();

$stmtQty = $pdo->prepare("
    SELECT COALESCE(SUM(dt.jumlah), 0) AS total_terjual
    FROM detail_transaksi dt
    INNER JOIN transaksi t ON t.id_transaksi = dt.id_transaksi
    WHERE t.status = 'selesai' AND t.tanggal BETWEEN ? AND ?
");
$stmtQty->execute([$from, $to]);
$totalTerjualPeriode = (int) $stmtQty->fetchColumn();

// Titik penjualan tertinggi
$peakLabel = '-';
$peakValue = 0;
foreach ($values as $idx => $val) {
    if ($val > $peakValue) {
        $peakValue = $val;
        $peakLabel = $labels[$idx];
    }
}

echo json_encode([
    'period'      => $period,
    'periodLabel' => $periodLabel,
    'lineChart'   => [
        'labels' => $labels,
        'values' => $values,
    ],
    'barChart'    => [
        'labels' => $barLabels,
        'values' => $barValues,
    ],
    'pieChart'    => [
        'labels' => $pieLabels,
        'values' => $pieValues,
        'qtys'   => $pieQtys,
    ],
    'summary'     => [
        'total_transaksi'  => (int) ($sumRow['total_transaksi'] ?? 0),
        'total_pendapatan' => (float) ($sumRow['total_pendapatan'] ?? 0),
        'total_terjual'    => $totalTerjualPeriode,
        'peak_label'       => $peakLabel,
        'peak_value'       => $peakValue,
    ],
]);

