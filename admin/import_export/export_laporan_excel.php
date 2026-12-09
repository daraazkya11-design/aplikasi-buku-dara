<?php
/**
 * Export Laporan Penjualan ke Excel (.xlsx) menggunakan PhpSpreadsheet
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$tglAwal = trim($_GET['tanggal_awal'] ?? date('Y-01-01'));
$tglAkhir = trim($_GET['tanggal_akhir'] ?? date('Y-m-d'));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAwal)) $tglAwal = date('Y-01-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAkhir)) $tglAkhir = date('Y-m-d');
if ($tglAwal > $tglAkhir) {
    $tmp = $tglAwal;
    $tglAwal = $tglAkhir;
    $tglAkhir = $tmp;
}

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

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Laporan Penjualan');

$sheet->mergeCells('A1:G1');
$sheet->setCellValue('A1', 'PINKBOOK STORE - LAPORAN PENJUALAN');
$sheet->getStyle('A1')->applyFromArray([
    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'B8256E']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
]);

$sheet->mergeCells('A2:G2');
$sheet->setCellValue('A2', 'Periode: ' . format_tanggal($tglAwal) . ' s/d ' . format_tanggal($tglAkhir));
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$headers = ['No', 'Nomor Transaksi', 'Tanggal', 'Pelanggan', 'Kasir', 'Jumlah Barang', 'Total (Rp)'];
$sheet->fromArray($headers, null, 'A4');

$sheet->getStyle('A4:G4')->applyFromArray([
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF69B4']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
]);

$rowIndex = 5;
$totalBarang = 0;
$totalPendapatan = 0.0;
foreach ($rows as $idx => $r) {
    $qty = (int) $r['jumlah_barang'];
    $tot = (float) $r['total'];
    $totalBarang += $qty;
    $totalPendapatan += $tot;

    $sheet->setCellValue('A' . $rowIndex, $idx + 1);
    $sheet->setCellValue('B' . $rowIndex, $r['nomor_transaksi']);
    $sheet->setCellValue('C' . $rowIndex, date('d/m/Y H:i', strtotime($r['tanggal'])));
    $sheet->setCellValue('D' . $rowIndex, $r['nama_pelanggan']);
    $sheet->setCellValue('E' . $rowIndex, $r['nama_kasir']);
    $sheet->setCellValue('F' . $rowIndex, $qty);
    $sheet->setCellValue('G' . $rowIndex, $tot);
    $sheet->getStyle('G' . $rowIndex)->getNumberFormat()->setFormatCode('#,##0');
    $rowIndex++;
}

// Baris Total
$sheet->mergeCells("A{$rowIndex}:E{$rowIndex}");
$sheet->setCellValue("A{$rowIndex}", 'TOTAL KESELURUHAN');
$sheet->setCellValue("F{$rowIndex}", $totalBarang);
$sheet->setCellValue("G{$rowIndex}", $totalPendapatan);
$sheet->getStyle("A{$rowIndex}:G{$rowIndex}")->applyFromArray([
    'font' => ['bold' => true],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFE4F0']],
]);
$sheet->getStyle("G{$rowIndex}")->getNumberFormat()->setFormatCode('#,##0');
$sheet->getStyle("A4:G{$rowIndex}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

foreach (range('A', 'G') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$filename = 'laporan_penjualan_pinkbook_' . date('Ymd_His') . '.xlsx';
if (ob_get_length()) {
    ob_end_clean();
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
