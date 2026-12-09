<?php
/**
 * Proses Import Data Buku dari Excel (.xls / .xlsx) menggunakan PhpSpreadsheet
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/import_export/index.php');
}

if (!verify_csrf()) {
    set_flash('error', 'Import Gagal', 'Token keamanan tidak valid.');
    redirect('admin/import_export/index.php');
}

if (!isset($_FILES['file_excel']) || $_FILES['file_excel']['error'] !== UPLOAD_ERR_OK) {
    set_flash('error', 'Import Gagal', 'Silakan pilih file Excel yang valid untuk diupload.');
    redirect('admin/import_export/index.php');
}

$file = $_FILES['file_excel'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['xls', 'xlsx'], true)) {
    set_flash('error', 'Import Gagal', 'Format file wajib .xls atau .xlsx.');
    redirect('admin/import_export/index.php');
}

if ($file['size'] > 5 * 1024 * 1024) {
    set_flash('error', 'Import Gagal', 'Ukuran file Excel maksimal 5 MB.');
    redirect('admin/import_export/index.php');
}

try {
    $spreadsheet = IOFactory::load($file['tmp_name']);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray(null, true, true, false);
} catch (Exception $e) {
    set_flash('error', 'Import Gagal', 'File Excel tidak dapat dibaca: ' . $e->getMessage());
    redirect('admin/import_export/index.php');
}

if (count($rows) < 2) {
    set_flash('error', 'Import Gagal', 'File Excel kosong atau tidak memiliki baris data.');
    redirect('admin/import_export/index.php');
}

// Validasi header kolom
$expectedHeaders = [
    'kode buku',
    'judul buku',
    'penulis',
    'penerbit',
    'tahun terbit',
    'kategori',
    'harga',
    'stok',
];

$actualHeaders = array_map(function ($h) {
    return strtolower(trim((string) $h));
}, array_slice($rows[0], 0, 8));

if ($actualHeaders !== $expectedHeaders) {
    $_SESSION['import_errors'] = [
        'Header kolom Excel tidak sesuai template.',
        'Urutan kolom yang diharapkan: Kode Buku | Judul Buku | Penulis | Penerbit | Tahun Terbit | Kategori | Harga | Stok',
    ];
    set_flash('error', 'Import Gagal', 'Struktur kolom Excel tidak sesuai. Gunakan template yang tersedia.');
    redirect('admin/import_export/index.php');
}

// Peta kategori (case-insensitive)
$katRows = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori')->fetchAll();
$kategoriMap = [];
foreach ($katRows as $kr) {
    $kategoriMap[strtolower(trim($kr['nama_kategori']))] = (int) $kr['id_kategori'];
}

// Kode buku yang sudah ada di DB
$existingCodes = [];
foreach ($pdo->query('SELECT kode_buku FROM buku')->fetchAll(PDO::FETCH_COLUMN) as $kc) {
    $existingCodes[strtoupper(trim($kc))] = true;
}

$errors = [];
$validData = [];
$seenCodes = [];
$maxYear = (int) date('Y') + 1;

for ($i = 1; $i < count($rows); $i++) {
    $rowNum = $i + 1;
    $row = $rows[$i];

    $kode     = strtoupper(trim((string) ($row[0] ?? '')));
    $judul    = trim((string) ($row[1] ?? ''));
    $penulis  = trim((string) ($row[2] ?? ''));
    $penerbit = trim((string) ($row[3] ?? ''));
    $tahun    = trim((string) ($row[4] ?? ''));
    $kategori = trim((string) ($row[5] ?? ''));
    $hargaRaw = trim((string) ($row[6] ?? ''));
    $stokRaw  = trim((string) ($row[7] ?? ''));

    // Abaikan baris yang benar-benar kosong
    if ($kode === '' && $judul === '' && $penulis === '' && $penerbit === '' && $tahun === '' && $kategori === '' && $hargaRaw === '' && $stokRaw === '') {
        continue;
    }

    $rowErr = [];
    if ($kode === '') $rowErr[] = 'Kode Buku kosong';
    if ($judul === '') $rowErr[] = 'Judul Buku kosong';
    if ($penulis === '') $rowErr[] = 'Penulis kosong';
    if ($penerbit === '') $rowErr[] = 'Penerbit kosong';

    if (!ctype_digit($tahun) || (int) $tahun < 1901 || (int) $tahun > $maxYear) {
        $rowErr[] = 'Tahun Terbit tidak valid (' . $tahun . ')';
    }

    $katKey = strtolower($kategori);
    if ($kategori === '' || !isset($kategoriMap[$katKey])) {
        $rowErr[] = 'Kategori "' . $kategori . '" tidak ditemukan di database';
    }

    $hargaNormalized = str_replace(['Rp', 'rp', ' '], '', $hargaRaw);
    if (is_numeric($hargaNormalized)) {
        $hargaClean = $hargaNormalized;
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $hargaNormalized)) {
        $hargaClean = str_replace(['.', ','], ['', '.'], $hargaNormalized);
    } elseif (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $hargaNormalized)) {
        $hargaClean = str_replace(',', '', $hargaNormalized);
    } else {
        $hargaClean = $hargaNormalized;
    }

    if ($hargaClean === '' || !is_numeric($hargaClean) || (float) $hargaClean < 0) {
        $rowErr[] = 'Harga tidak valid (' . $hargaRaw . ')';
    }

    if ($stokRaw === '' || !is_numeric($stokRaw) || (float) $stokRaw < 0 || floor((float) $stokRaw) != (float) $stokRaw) {
        $rowErr[] = 'Stok harus bilangan bulat >= 0 (' . $stokRaw . ')';
    }

    if ($kode !== '' && isset($existingCodes[$kode])) {
        $rowErr[] = 'Kode Buku "' . $kode . '" sudah ada di database';
    }
    if ($kode !== '' && isset($seenCodes[$kode])) {
        $rowErr[] = 'Kode Buku "' . $kode . '" duplikat di dalam file Excel';
    }

    if (!empty($rowErr)) {
        $errors[] = "Baris {$rowNum}: " . implode('; ', $rowErr);
    } else {
        $seenCodes[$kode] = true;
        $validData[] = [
            'kode_buku'    => $kode,
            'judul_buku'   => $judul,
            'penulis'      => $penulis,
            'penerbit'     => $penerbit,
            'tahun_terbit' => (int) $tahun,
            'id_kategori'  => $kategoriMap[$katKey],
            'harga'        => (float) $hargaClean,
            'stok'         => (int) $stokRaw,
        ];
    }
}

if (!empty($errors)) {
    $_SESSION['import_errors'] = $errors;
    set_flash('error', 'Import Gagal', 'Ditemukan ' . count($errors) . ' kesalahan data. Periksa daftar kesalahan di bawah.');
    redirect('admin/import_export/index.php');
}

if (empty($validData)) {
    set_flash('warning', 'Import Dibatalkan', 'Tidak ada baris data yang dapat diimport.');
    redirect('admin/import_export/index.php');
}

try {
    $pdo->beginTransaction();
    $stmtInsert = $pdo->prepare("
        INSERT INTO buku (kode_buku, judul_buku, penulis, penerbit, tahun_terbit, id_kategori, harga, stok)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($validData as $item) {
        $stmtInsert->execute([
            $item['kode_buku'],
            $item['judul_buku'],
            $item['penulis'],
            $item['penerbit'],
            $item['tahun_terbit'],
            $item['id_kategori'],
            $item['harga'],
            $item['stok'],
        ]);
    }
    $pdo->commit();

    set_flash('success', 'Import Berhasil', count($validData) . ' data buku berhasil diimport ke database.');
    redirect('admin/buku/index.php');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'Import Gagal', 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage());
    redirect('admin/import_export/index.php');
}
