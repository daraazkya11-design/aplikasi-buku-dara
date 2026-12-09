<?php
/**
 * Download Template Excel Import Data Buku (.xlsx)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Template Import Buku');

$headers = [
    'Kode Buku',
    'Judul Buku',
    'Penulis',
    'Penerbit',
    'Tahun Terbit',
    'Kategori',
    'Harga',
    'Stok',
];

$sheet->fromArray($headers, null, 'A1');

// Contoh baris template
$samples = [
    ['BK101', 'Pemrograman Web Modern', 'Andi Pratama', 'Informatika', 2025, 'Teknologi', 115000, 20],
    ['BK102', 'Senja di Kota Bandung', 'Dara Lestari', 'Bentang Pustaka', 2024, 'Novel', 89000, 15],
];
$sheet->fromArray($samples, null, 'A2');

$sheet->getStyle('A1:H1')->applyFromArray([
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF69B4']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
]);

foreach (range('A', 'H') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$filename = 'template_import_buku_pinkbook.xlsx';
if (ob_get_length()) {
    ob_end_clean();
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
