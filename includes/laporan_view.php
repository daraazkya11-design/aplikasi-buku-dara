<?php
/**
 * Komponen Laporan Penjualan (Admin & Kasir)
 * Filter tanggal awal & tanggal akhir, menampilkan ringkasan dan daftar transaksi.
 */

$tglAwal = trim($_GET['tanggal_awal'] ?? date('Y-01-01'));
$tglAkhir = trim($_GET['tanggal_akhir'] ?? date('Y-m-d'));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAwal)) {
    $tglAwal = date('Y-01-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAkhir)) {
    $tglAkhir = date('Y-m-d');
}
if ($tglAwal > $tglAkhir) {
    $tmp = $tglAwal;
    $tglAwal = $tglAkhir;
    $tglAkhir = $tmp;
}

$from = $tglAwal . ' 00:00:00';
$to = $tglAkhir . ' 23:59:59';

$stmt = $pdo->prepare("
    SELECT t.id_transaksi, t.nomor_transaksi, t.tanggal, t.total, t.bayar, t.kembalian, t.status,
           p.nama_pelanggan, u.nama AS nama_kasir,
           COALESCE(SUM(dt.jumlah), 0) AS jumlah_barang
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN users u ON u.id_user = t.id_user
    LEFT JOIN detail_transaksi dt ON dt.id_transaksi = t.id_transaksi
    WHERE t.status = 'selesai' AND t.tanggal BETWEEN ? AND ?
    GROUP BY t.id_transaksi
    ORDER BY t.tanggal DESC, t.id_transaksi DESC
");
$stmt->execute([$from, $to]);
$laporanRows = $stmt->fetchAll();

$totalTransaksi = count($laporanRows);
$totalBarang = 0;
$totalPendapatan = 0.0;
foreach ($laporanRows as $lr) {
    $totalBarang += (int) $lr['jumlah_barang'];
    $totalPendapatan += (float) $lr['total'];
}

$isAdmin = (current_user()['role'] ?? '') === 'admin';
$detailUrlBase = $isAdmin ? base_url('admin/transaksi/detail.php?id=') : base_url('kasir/detail_transaksi.php?id=');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 no-print">
    <div>
        <h4 class="fw-bold mb-0">Laporan Penjualan</h4>
        <small class="text-muted">Periode: <?= e(format_tanggal($tglAwal)) ?> s/d <?= e(format_tanggal($tglAkhir)) ?></small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" onclick="window.print()" class="btn btn-outline-pink">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
        <?php if ($isAdmin): ?>
            <a href="<?= e(base_url('admin/import_export/export_laporan_excel.php?tanggal_awal=' . urlencode($tglAwal) . '&tanggal_akhir=' . urlencode($tglAkhir))) ?>"
               class="btn btn-success rounded-3">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </a>
            <a href="<?= e(base_url('admin/import_export/export_pdf.php?type=penjualan&tanggal_awal=' . urlencode($tglAwal) . '&tanggal_akhir=' . urlencode($tglAkhir))) ?>"
               class="btn btn-pink" target="_blank">
                <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Tanggal -->
<div class="card-pink p-3 mb-4 no-print">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-medium">Tanggal Awal</label>
            <input type="date" name="tanggal_awal" class="form-control" value="<?= e($tglAwal) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-medium">Tanggal Akhir</label>
            <input type="date" name="tanggal_akhir" class="form-control" value="<?= e($tglAkhir) ?>" required>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-pink flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Tampilkan Laporan
            </button>
            <a href="?" class="btn btn-outline-pink">Reset</a>
        </div>
    </form>
</div>

<!-- Ringkasan Total -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="small text-muted">Total Transaksi Selesai</div>
            <div class="fs-3 fw-bold text-pink"><?= number_format($totalTransaksi) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="small text-muted">Total Buku Terjual</div>
            <div class="fs-3 fw-bold text-pink"><?= number_format($totalBarang) ?> Eks</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="small text-muted">Total Pendapatan</div>
            <div class="fs-3 fw-bold text-pink"><?= e(format_rupiah($totalPendapatan)) ?></div>
        </div>
    </div>
</div>

<!-- Tabel Laporan -->
<div class="card-pink overflow-hidden">
    <div class="card-header-pink d-flex justify-content-between align-items-center">
        <div>
            <h6 class="fw-bold mb-0 text-pink">PinkBook Store &mdash; Laporan Penjualan</h6>
            <small class="text-muted">Periode <?= e(format_tanggal($tglAwal)) ?> s/d <?= e(format_tanggal($tglAkhir)) ?></small>
        </div>
        <small class="text-muted">Dicetak: <?= e(date('d/m/Y H:i')) ?></small>
    </div>
    <div class="table-responsive p-3">
        <table class="table table-pink align-middle mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nomor Transaksi</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Kasir</th>
                    <th class="text-center">Jumlah Barang</th>
                    <th class="text-end">Total</th>
                    <th class="text-center no-print">Detail</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($laporanRows)): ?>
                    <?php foreach ($laporanRows as $idx => $r): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td class="fw-semibold"><?= e($r['nomor_transaksi']) ?></td>
                            <td class="small"><?= e(format_tanggal($r['tanggal'], true)) ?></td>
                            <td><?= e($r['nama_pelanggan']) ?></td>
                            <td><?= e($r['nama_kasir']) ?></td>
                            <td class="text-center"><span class="badge bg-pink-subtle"><?= (int) $r['jumlah_barang'] ?></span></td>
                            <td class="text-end fw-semibold text-pink"><?= e(format_rupiah($r['total'])) ?></td>
                            <td class="text-center no-print">
                                <a href="<?= e($detailUrlBase . $r['id_transaksi']) ?>" class="btn btn-sm btn-outline-pink">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada transaksi pada periode tersebut.</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="5" class="text-end">TOTAL KESELURUHAN</td>
                    <td class="text-center"><?= number_format($totalBarang) ?></td>
                    <td class="text-end text-pink"><?= e(format_rupiah($totalPendapatan)) ?></td>
                    <td class="no-print"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

