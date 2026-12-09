<?php
/**
 * Detail Pelanggan & Riwayat Transaksi (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

$idPelanggan = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = ?');
$stmt->execute([$idPelanggan]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    set_flash('error', 'Tidak Ditemukan', 'Data pelanggan tidak ditemukan.');
    redirect('admin/pelanggan/index.php');
}

$stmtTrx = $pdo->prepare("
    SELECT t.*, u.nama AS nama_kasir
    FROM transaksi t
    INNER JOIN users u ON u.id_user = t.id_user
    WHERE t.id_pelanggan = ?
    ORDER BY t.tanggal DESC
");
$stmtTrx->execute([$idPelanggan]);
$riwayat = $stmtTrx->fetchAll();

$pageTitle = 'Detail Pelanggan';
$pageTitleHeader = 'Detail Pelanggan';
$activeMenu = 'pelanggan';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Detail Pelanggan</h4>
    <div class="d-flex gap-2">
        <a href="<?= e(base_url('admin/pelanggan/edit.php?id=' . $pelanggan['id_pelanggan'])) ?>" class="btn btn-pink">
            <i class="bi bi-pencil-square me-1"></i> Edit
        </a>
        <a href="<?= e(base_url('admin/pelanggan/index.php')) ?>" class="btn btn-outline-pink">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-pink p-4">
            <span class="badge badge-pink mb-2"><?= e($pelanggan['kode_pelanggan']) ?></span>
            <h5 class="fw-bold mb-3"><?= e($pelanggan['nama_pelanggan']) ?></h5>
            <div class="small mb-2"><strong>No. Telepon:</strong><br><?= e($pelanggan['no_telepon']) ?></div>
            <div class="small mb-2"><strong>Email:</strong><br><?= e($pelanggan['email'] ?: '-') ?></div>
            <div class="small mb-0"><strong>Alamat:</strong><br><?= e($pelanggan['alamat'] ?: '-') ?></div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-pink overflow-hidden">
            <div class="card-header-pink">
                <h6 class="fw-bold mb-0 text-pink">Riwayat Pembelian Pelanggan</h6>
            </div>
            <div class="table-responsive p-3">
                <table class="table table-pink align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No. Transaksi</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($riwayat)): ?>
                            <?php foreach ($riwayat as $r): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($r['nomor_transaksi']) ?></td>
                                    <td class="small"><?= e(format_tanggal($r['tanggal'], true)) ?></td>
                                    <td><?= e($r['nama_kasir']) ?></td>
                                    <td class="fw-semibold text-pink"><?= e(format_rupiah($r['total'])) ?></td>
                                    <td>
                                        <span class="badge <?= $r['status'] === 'selesai' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                            <?= e(ucfirst($r['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?= e(base_url('admin/transaksi/detail.php?id=' . $r['id_transaksi'])) ?>" class="btn btn-sm btn-outline-pink">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Pelanggan belum memiliki transaksi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

