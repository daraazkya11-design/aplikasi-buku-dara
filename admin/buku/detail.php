<?php
/**
 * Detail Data Buku (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

$idBuku = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT b.*, k.nama_kategori
    FROM buku b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE b.id_buku = ?
");
$stmt->execute([$idBuku]);
$buku = $stmt->fetch();

if (!$buku) {
    set_flash('error', 'Tidak Ditemukan', 'Data buku tidak ditemukan.');
    redirect('admin/buku/index.php');
}

$stmtSold = $pdo->prepare("
    SELECT COALESCE(SUM(dt.jumlah), 0)
    FROM detail_transaksi dt
    INNER JOIN transaksi t ON t.id_transaksi = dt.id_transaksi
    WHERE dt.id_buku = ? AND t.status = 'selesai'
");
$stmtSold->execute([$idBuku]);
$totalTerjual = (int) $stmtSold->fetchColumn();

$pageTitle = 'Detail Buku';
$pageTitleHeader = 'Detail Informasi Buku';
$activeMenu = 'buku';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Detail Buku</h4>
    <div class="d-flex gap-2">
        <a href="<?= e(base_url('admin/buku/edit.php?id=' . $buku['id_buku'])) ?>" class="btn btn-pink">
            <i class="bi bi-pencil-square me-1"></i> Edit
        </a>
        <a href="<?= e(base_url('admin/buku/index.php')) ?>" class="btn btn-outline-pink">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<div class="card-pink p-4">
    <div class="row g-4 align-items-center">
        <div class="col-md-4 text-center">
            <img src="<?= e(book_cover_url($buku['foto_buku'])) ?>"
                 alt="<?= e($buku['judul_buku']) ?>"
                 class="img-fluid rounded-4 shadow-sm border"
                 style="max-height: 340px; object-fit: cover; border-color: var(--border-pink) !important;">
        </div>
        <div class="col-md-8">
            <span class="badge badge-pink mb-2"><?= e($buku['nama_kategori']) ?></span>
            <h3 class="fw-bold mb-1"><?= e($buku['judul_buku']) ?></h3>
            <p class="text-muted mb-3">Kode Buku: <strong><?= e($buku['kode_buku']) ?></strong></p>

            <table class="table table-borderless mb-0">
                <tr>
                    <th width="160" class="text-muted">Penulis</th>
                    <td>: <?= e($buku['penulis']) ?></td>
                </tr>
                <tr>
                    <th class="text-muted">Penerbit</th>
                    <td>: <?= e($buku['penerbit']) ?></td>
                </tr>
                <tr>
                    <th class="text-muted">Tahun Terbit</th>
                    <td>: <?= e($buku['tahun_terbit']) ?></td>
                </tr>
                <tr>
                    <th class="text-muted">Harga Jual</th>
                    <td>: <strong class="text-pink fs-5"><?= e(format_rupiah($buku['harga'])) ?></strong></td>
                </tr>
                <tr>
                    <th class="text-muted">Stok Tersedia</th>
                    <td>: <span class="badge bg-pink-subtle"><?= (int) $buku['stok'] ?> eksemplar</span></td>
                </tr>
                <tr>
                    <th class="text-muted">Total Terjual</th>
                    <td>: <?= number_format($totalTerjual) ?> eksemplar</td>
                </tr>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

