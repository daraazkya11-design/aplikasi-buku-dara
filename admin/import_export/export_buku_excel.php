<?php
/**
 * Export Data Buku ke Excel (.xlsx) menggunakan PhpSpreadsheet
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$rows = $pdo->query("
    SELECT b.kode_buku, b.judul_buku, b.penulis, b.penerbit, b.tahun_terbit, k.nama_kategori, b.harga, b.stok
    FROM buku b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    ORDER BY b.kode_buku ASC
")->fetchAll();

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Data Buku');

// Judul Laporan
$sheet->mergeCells('A1:H1');
$sheet->setCellValue('A1', 'PINKBOOK STORE - DATA BUKU');
$sheet->getStyle('A1')->applyFromArray([
    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'B8256E']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
]);

$sheet->mergeCells('A2:H2');
$sheet->setCellValue('A2', 'Tanggal Export: ' . date('d/m/Y H:i'));
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$headers = ['Kode Buku', 'Judul Buku', 'Penulis', 'Penerbit', 'Tahun Terbit', 'Kategori', 'Harga', 'Stok'];
$sheet->fromArray($headers, null, 'A4');

$sheet->getStyle('A4:H4')->applyFromArray([
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF69B4']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
]);

$rowIndex = 5;
foreach ($rows as $r) {
    $sheet->setCellValue('A' . $rowIndex, $r['kode_buku']);
    $sheet->setCellValue('B' . $rowIndex, $r['judul_buku']);
    $sheet->setCellValue('C' . $rowIndex, $r['penulis']);
    $sheet->setCellValue('D' . $rowIndex, $r['penerbit']);
    $sheet->setCellValue('E' . $rowIndex, (int) $r['tahun_terbit']);
    $sheet->setCellValue('F' . $rowIndex, $r['nama_kategori']);
    $sheet->setCellValue('G' . $rowIndex, (float) $r['harga']);
    $sheet->setCellValue('H' . $rowIndex, (int) $r['stok']);
    $sheet->getStyle('G' . $rowIndex)->getNumberFormat()->setFormatCode('#,##0');
    $rowIndex++;
}

$lastRow = max(4, $rowIndex - 1);
$sheet->getStyle("A4:H{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

foreach (range('A', 'H') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$filename = 'data_buku_pinkbook_' . date('Ymd_His') . '.xlsx';
if (ob_get_length()) {
    ob_end_clean();
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
