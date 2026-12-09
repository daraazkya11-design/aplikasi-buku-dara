<?php
/**
 * Export PDF (Data Buku, Data Pelanggan, Laporan Transaksi, Laporan Penjualan) menggunakan Dompdf
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$type = $_GET['type'] ?? 'penjualan';
$tglAwal = trim($_GET['tanggal_awal'] ?? date('Y-01-01'));
$tglAkhir = trim($_GET['tanggal_akhir'] ?? date('Y-m-d'));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAwal)) $tglAwal = date('Y-01-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAkhir)) $tglAkhir = date('Y-m-d');
if ($tglAwal > $tglAkhir) {
    $tmp = $tglAwal;
    $tglAwal = $tglAkhir;
    $tglAkhir = $tmp;
}

$reportTitle = '';
$periodText = 'Semua Data';
$tableHead = '';
$tableBody = '';
$totalSummaryHtml = '';
$orientation = 'portrait';

if ($type === 'buku') {
    $reportTitle = 'Laporan Data Buku';
    $orientation = 'landscape';
    $rows = $pdo->query("
        SELECT b.*, k.nama_kategori
        FROM buku b
        INNER JOIN kategori k ON k.id_kategori = b.id_kategori
        ORDER BY b.kode_buku ASC
    ")->fetchAll();

    $tableHead = '<tr><th>No</th><th>Kode</th><th>Judul Buku</th><th>Penulis</th><th>Penerbit</th><th>Tahun</th><th>Kategori</th><th class="right">Harga</th><th class="center">Stok</th></tr>';
    $totalStok = 0;
    foreach ($rows as $i => $r) {
        $totalStok += (int) $r['stok'];
        $tableBody .= '<tr>
            <td class="center">' . ($i + 1) . '</td>
            <td>' . e($r['kode_buku']) . '</td>
            <td>' . e($r['judul_buku']) . '</td>
            <td>' . e($r['penulis']) . '</td>
            <td>' . e($r['penerbit']) . '</td>
            <td class="center">' . e($r['tahun_terbit']) . '</td>
            <td>' . e($r['nama_kategori']) . '</td>
            <td class="right">' . e(format_rupiah($r['harga'])) . '</td>
            <td class="center">' . (int) $r['stok'] . '</td>
        </tr>';
    }
    $totalSummaryHtml = '<strong>Total Judul Buku:</strong> ' . count($rows) . ' judul &nbsp;|&nbsp; <strong>Total Stok:</strong> ' . number_format($totalStok) . ' eksemplar';
} elseif ($type === 'pelanggan') {
    $reportTitle = 'Laporan Data Pelanggan';
    $rows = $pdo->query('SELECT * FROM pelanggan ORDER BY id_pelanggan ASC')->fetchAll();
    $tableHead = '<tr><th>No</th><th>Kode</th><th>Nama Pelanggan</th><th>No. Telepon</th><th>Email</th><th>Alamat</th></tr>';
    foreach ($rows as $i => $r) {
        $tableBody .= '<tr>
            <td class="center">' . ($i + 1) . '</td>
            <td>' . e($r['kode_pelanggan']) . '</td>
            <td>' . e($r['nama_pelanggan']) . '</td>
            <td>' . e($r['no_telepon']) . '</td>
            <td>' . e($r['email'] ?: '-') . '</td>
            <td>' . e($r['alamat'] ?: '-') . '</td>
        </tr>';
    }
    $totalSummaryHtml = '<strong>Total Pelanggan Terdaftar:</strong> ' . count($rows) . ' pelanggan';
} elseif ($type === 'transaksi') {
    $reportTitle = 'Laporan Data Transaksi';
    $orientation = 'landscape';
    $rows = $pdo->query("
        SELECT t.*, p.nama_pelanggan, u.nama AS nama_kasir
        FROM transaksi t
        INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
        INNER JOIN users u ON u.id_user = t.id_user
        ORDER BY t.tanggal DESC
    ")->fetchAll();
    $tableHead = '<tr><th>No</th><th>No. Transaksi</th><th>Tanggal</th><th>Pelanggan</th><th>Kasir</th><th class="right">Total</th><th class="right">Bayar</th><th class="right">Kembalian</th><th class="center">Status</th></tr>';
    $sumSelesai = 0.0;
    $countSelesai = 0;
    foreach ($rows as $i => $r) {
        if ($r['status'] === 'selesai') {
            $sumSelesai += (float) $r['total'];
            $countSelesai++;
        }
        $tableBody .= '<tr>
            <td class="center">' . ($i + 1) . '</td>
            <td>' . e($r['nomor_transaksi']) . '</td>
            <td>' . e(date('d/m/Y H:i', strtotime($r['tanggal']))) . '</td>
            <td>' . e($r['nama_pelanggan']) . '</td>
            <td>' . e($r['nama_kasir']) . '</td>
            <td class="right">' . e(format_rupiah($r['total'])) . '</td>
            <td class="right">' . e(format_rupiah($r['bayar'])) . '</td>
            <td class="right">' . e(format_rupiah($r['kembalian'])) . '</td>
            <td class="center">' . e(ucfirst($r['status'])) . '</td>
        </tr>';
    }
    $totalSummaryHtml = '<strong>Total Transaksi:</strong> ' . count($rows) . ' (' . $countSelesai . ' selesai) &nbsp;|&nbsp; <strong>Total Omzet Selesai:</strong> ' . e(format_rupiah($sumSelesai));
} else {
    $type = 'penjualan';
    $reportTitle = 'Laporan Penjualan Buku';
    $periodText = format_tanggal($tglAwal) . ' s/d ' . format_tanggal($tglAkhir);
    $stmt = $pdo->prepare("
        SELECT t.nomor_transaksi, t.tanggal, p.nama_pelanggan, u.nama AS nama_kasir,
               COALESCE(SUM(dt.jumlah), 0) AS jumlah_barang, t.total
        FROM transaksi t
        INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
        INNER JOIN users u ON u.id_user = t.id_user
        LEFT JOIN detail_transaksi dt ON dt.id_transaksi = t.id_transaksi
        WHERE t.status = 'selesai' AND t.tanggal BETWEEN ? AND ?
        GROUP BY t.id_transaksi
        ORDER BY t.tanggal DESC
    ");
    $stmt->execute([$tglAwal . ' 00:00:00', $tglAkhir . ' 23:59:59']);
    $rows = $stmt->fetchAll();

    $tableHead = '<tr><th>No</th><th>Nomor Transaksi</th><th>Tanggal</th><th>Pelanggan</th><th>Kasir</th><th class="center">Jumlah Barang</th><th class="right">Total</th></tr>';
    $totalQty = 0;
    $totalOmzet = 0.0;
    foreach ($rows as $i => $r) {
        $totalQty += (int) $r['jumlah_barang'];
        $totalOmzet += (float) $r['total'];
        $tableBody .= '<tr>
            <td class="center">' . ($i + 1) . '</td>
            <td>' . e($r['nomor_transaksi']) . '</td>
            <td>' . e(date('d/m/Y H:i', strtotime($r['tanggal']))) . '</td>
            <td>' . e($r['nama_pelanggan']) . '</td>
            <td>' . e($r['nama_kasir']) . '</td>
            <td class="center">' . (int) $r['jumlah_barang'] . '</td>
            <td class="right">' . e(format_rupiah($r['total'])) . '</td>
        </tr>';
    }
    if (empty($rows)) {
        $tableBody = '<tr><td colspan="7" class="center">Tidak ada data transaksi pada periode ini.</td></tr>';
    }
    $totalSummaryHtml = '<strong>Total Transaksi:</strong> ' . count($rows) . ' &nbsp;|&nbsp; <strong>Total Buku Terjual:</strong> ' . number_format($totalQty) . ' &nbsp;|&nbsp; <strong>Total Pendapatan:</strong> ' . e(format_rupiah($totalOmzet));
}

$logoSvgPath = __DIR__ . '/../../assets/images/logo.svg';
$logoDataUri = '';
if (file_exists($logoSvgPath)) {
    $logoDataUri = 'data:image/svg+xml;base64,' . base64_encode(file_get_contents($logoSvgPath));
}

$tanggalCetak = format_tanggal(date('Y-m-d')) . ' ' . date('H:i') . ' WIB';

$html = '<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #2D1E2F; }
    .header { border-bottom: 3px solid #FF69B4; padding-bottom: 10px; margin-bottom: 14px; }
    .header-table { width: 100%; border-collapse: collapse; }
    .store-name { font-size: 18px; font-weight: bold; color: #D81B60; margin: 0; }
    .store-tagline { font-size: 10px; color: #6E5A6C; margin: 2px 0 0; }
    .report-title { font-size: 14px; font-weight: bold; color: #2D1E2F; text-align: right; margin: 0; }
    .report-meta { font-size: 10px; color: #6E5A6C; text-align: right; margin: 2px 0 0; }
    table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table.data th { background-color: #FF69B4; color: #FFFFFF; padding: 7px 6px; border: 1px solid #E8A6C5; font-size: 10px; }
    table.data td { padding: 6px; border: 1px solid #F3D1E2; font-size: 10px; }
    table.data tr:nth-child(even) td { background-color: #FFF5FA; }
    .summary-box { margin-top: 14px; padding: 10px 12px; background-color: #FFF5FA; border: 1px solid #FFC0CB; border-radius: 6px; font-size: 11px; }
    .footer-sign { margin-top: 22px; text-align: right; font-size: 10px; color: #6E5A6C; }
    .center { text-align: center; }
    .right { text-align: right; }
</style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td width="55">
                    ' . ($logoDataUri !== '' ? '<img src="' . $logoDataUri . '" width="44" height="44">' : '') . '
                </td>
                <td>
                    <p class="store-name">PinkBook Store</p>
                    <p class="store-tagline">Temukan Buku Favoritmu di Sini &bull; Jl. Literasi Indah No. 88, Bandung</p>
                </td>
                <td>
                    <p class="report-title">' . e($reportTitle) . '</p>
                    <p class="report-meta">Periode: ' . e($periodText) . '</p>
                    <p class="report-meta">Tanggal Cetak: ' . e($tanggalCetak) . '</p>
                </td>
            </tr>
        </table>
    </div>

    <table class="data">
        <thead>' . $tableHead . '</thead>
        <tbody>' . $tableBody . '</tbody>
    </table>

    <div class="summary-box">' . $totalSummaryHtml . '</div>

    <div class="footer-sign">
        Dicetak oleh Sistem PinkBook Store pada ' . e($tanggalCetak) . '
    </div>
</body>
</html>';

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', $orientation);
$dompdf->render();

$filename = 'laporan_' . $type . '_pinkbook_' . date('Ymd_His') . '.pdf';
if (ob_get_length()) {
    ob_end_clean();
}
$dompdf->stream($filename, ['Attachment' => false]);
exit;
