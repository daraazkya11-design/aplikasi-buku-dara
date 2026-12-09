<?php
/**
 * Halaman Hub Import & Export (Excel & PDF) - Admin
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

$importErrors = $_SESSION['import_errors'] ?? [];
unset($_SESSION['import_errors']);

$kategoriList = $pdo->query('SELECT nama_kategori FROM kategori ORDER BY nama_kategori ASC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Import & Export';
$pageTitleHeader = 'Import Excel, Export Excel & Export PDF';
$activeMenu = 'import_export';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Import &amp; Export Data</h4>
        <small class="text-muted">Kelola import buku dari Excel serta export laporan Excel &amp; PDF</small>
    </div>
</div>

<?php if (!empty($importErrors)): ?>
    <div class="alert alert-danger rounded-4 shadow-sm mb-4">
        <h6 class="fw-bold"><i class="bi bi-exclamation-octagon me-1"></i> Detail Kesalahan Import Excel:</h6>
        <ul class="mb-0 small">
            <?php foreach ($importErrors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Import Excel -->
    <div class="col-lg-6">
        <div class="card-pink h-100">
            <div class="card-header-pink d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-pink"><i class="bi bi-file-earmark-arrow-up me-1"></i> Import Data Buku dari Excel</h6>
                <a href="<?= e(base_url('admin/import_export/template_buku.php')) ?>" class="btn btn-sm btn-outline-pink">
                    <i class="bi bi-download me-1"></i> Template Excel (.xlsx)
                </a>
            </div>
            <div class="p-4">
                <p class="small text-muted">
                    Upload file Excel berformat <code>.xls</code> atau <code>.xlsx</code> dengan urutan kolom wajib:
                    <strong>Kode Buku, Judul Buku, Penulis, Penerbit, Tahun Terbit, Kategori, Harga, Stok</strong>.
                </p>

                <div class="p-3 rounded-4 bg-pink-soft-gradient border mb-3 small" style="border-color: var(--border-pink) !important;">
                    <div class="fw-semibold text-pink mb-1">Kategori Valid di Database:</div>
                    <div><?= e(implode(', ', $kategoriList)) ?></div>
                </div>

                <form method="POST" action="<?= e(base_url('admin/import_export/import_buku.php')) ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Pilih File Excel (.xls / .xlsx) <span class="text-danger">*</span></label>
                        <input type="file" name="file_excel" class="form-control" accept=".xls,.xlsx" required>
                    </div>
                    <button type="submit" class="btn btn-pink w-100">
                        <i class="bi bi-upload me-1"></i> Import Data Buku Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Export Excel -->
    <div class="col-lg-6">
        <div class="card-pink h-100">
            <div class="card-header-pink">
                <h6 class="fw-bold mb-0 text-pink"><i class="bi bi-file-earmark-excel me-1"></i> Export Data ke Excel (.xlsx)</h6>
            </div>
            <div class="p-4 d-flex flex-column gap-4">
                <div class="p-3 rounded-4 border" style="border-color: var(--border-pink) !important;">
                    <div class="fw-semibold mb-1">Export Data Buku (.xlsx)</div>
                    <p class="small text-muted mb-3">Mengunduh seluruh data buku beserta kategori, harga, dan stok terbaru.</p>
                    <a href="<?= e(base_url('admin/import_export/export_buku_excel.php')) ?>" class="btn btn-success rounded-3">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Download Excel Data Buku
                    </a>
                </div>

                <div class="p-3 rounded-4 border" style="border-color: var(--border-pink) !important;">
                    <div class="fw-semibold mb-2">Export Laporan Penjualan (.xlsx)</div>
                    <form method="GET" action="<?= e(base_url('admin/import_export/export_laporan_excel.php')) ?>" class="row g-2 align-items-end">
                        <div class="col-6">
                            <label class="form-label small mb-1">Tanggal Awal</label>
                            <input type="date" name="tanggal_awal" class="form-control form-control-sm" value="<?= e(date('Y-01-01')) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">Tanggal Akhir</label>
                            <input type="date" name="tanggal_akhir" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-success rounded-3 w-100 mt-1">
                                <i class="bi bi-file-earmark-excel me-1"></i> Download Excel Laporan Penjualan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Export PDF -->
    <div class="col-12">
        <div class="card-pink">
            <div class="card-header-pink">
                <h6 class="fw-bold mb-0 text-pink"><i class="bi bi-file-earmark-pdf me-1"></i> Export Laporan ke PDF (Dompdf)</h6>
            </div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="p-3 rounded-4 border h-100 d-flex flex-column justify-content-between" style="border-color: var(--border-pink) !important;">
                            <div>
                                <h6 class="fw-bold">Data Buku PDF</h6>
                                <p class="small text-muted">Daftar lengkap koleksi buku, harga, dan stok.</p>
                            </div>
                            <a href="<?= e(base_url('admin/import_export/export_pdf.php?type=buku')) ?>" target="_blank" class="btn btn-outline-pink">
                                <i class="bi bi-filetype-pdf me-1"></i> Export Data Buku PDF
                            </a>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded-4 border h-100 d-flex flex-column justify-content-between" style="border-color: var(--border-pink) !important;">
                            <div>
                                <h6 class="fw-bold">Data Pelanggan PDF</h6>
                                <p class="small text-muted">Daftar seluruh pelanggan terdaftar di PinkBook Store.</p>
                            </div>
                            <a href="<?= e(base_url('admin/import_export/export_pdf.php?type=pelanggan')) ?>" target="_blank" class="btn btn-outline-pink">
                                <i class="bi bi-filetype-pdf me-1"></i> Export Data Pelanggan PDF
                            </a>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded-4 border h-100 d-flex flex-column justify-content-between" style="border-color: var(--border-pink) !important;">
                            <div>
                                <h6 class="fw-bold">Laporan Transaksi PDF</h6>
                                <p class="small text-muted">Rekapitulasi transaksi beserta rincian statusnya.</p>
                            </div>
                            <a href="<?= e(base_url('admin/import_export/export_pdf.php?type=transaksi')) ?>" target="_blank" class="btn btn-outline-pink">
                                <i class="bi bi-filetype-pdf me-1"></i> Export Laporan Transaksi PDF
                            </a>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="p-3 rounded-4 bg-pink-soft-gradient border" style="border-color: var(--border-pink) !important;">
                            <h6 class="fw-bold text-pink mb-2">Laporan Penjualan PDF (Dengan Filter Tanggal)</h6>
                            <form method="GET" action="<?= e(base_url('admin/import_export/export_pdf.php')) ?>" target="_blank" class="row g-2 align-items-end">
                                <input type="hidden" name="type" value="penjualan">
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Tanggal Awal</label>
                                    <input type="date" name="tanggal_awal" class="form-control" value="<?= e(date('Y-01-01')) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Tanggal Akhir</label>
                                    <input type="date" name="tanggal_akhir" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-pink w-100">
                                        <i class="bi bi-file-earmark-pdf me-1"></i> Export Laporan Penjualan PDF
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

