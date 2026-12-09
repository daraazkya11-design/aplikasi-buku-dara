<?php
/**
 * Transaksi Penjualan Kasir (POS + Daftar Transaksi Terbaru)
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/transaksi_service.php';
require_role('kasir');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Token Tidak Valid', 'Silakan ulangi aksi Anda.');
        redirect('kasir/transaksi.php');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'create_transaction') {
        $idPelanggan = (int) ($_POST['id_pelanggan'] ?? 0);
        $items = $_POST['items'] ?? [];
        $bayar = (float) ($_POST['bayar'] ?? 0);

        $res = buat_transaksi($pdo, (int) current_user()['id_user'], $idPelanggan, $items, $bayar);
        if ($res['success']) {
            set_flash('success', 'Transaksi Berhasil', $res['message']);
            redirect('kasir/detail_transaksi.php?id=' . $res['id_transaksi']);
        } else {
            set_flash('error', 'Transaksi Gagal', $res['message']);
            redirect('kasir/transaksi.php');
        }
    }

    if ($action === 'cancel_transaction') {
        $res = batalkan_transaksi($pdo, (int) ($_POST['id_transaksi'] ?? 0));
        set_flash($res['success'] ? 'success' : 'error', $res['success'] ? 'Berhasil' : 'Gagal', $res['message']);
        redirect('kasir/transaksi.php');
    }
}

$recentList = $pdo->query("
    SELECT t.*, p.nama_pelanggan, u.nama AS nama_kasir
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN users u ON u.id_user = t.id_user
    ORDER BY t.tanggal DESC, t.id_transaksi DESC
    LIMIT 10
")->fetchAll();

$pageTitle = 'Transaksi Kasir';
$pageTitleHeader = 'Transaksi Penjualan (Kasir)';
$activeMenu = 'transaksi';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Kasir Penjualan Buku</h4>
        <small class="text-muted">Proses pembelian pelanggan secara cepat dan otomatis</small>
    </div>
    <a href="<?= e(base_url('kasir/laporan.php')) ?>" class="btn btn-outline-pink">
        <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan Transaksi
    </a>
</div>

<?php require_once __DIR__ . '/../includes/pos_view.php'; ?>

<!-- Riwayat Transaksi Terbaru -->
<div class="card-pink overflow-hidden mt-4">
    <div class="card-header-pink">
        <h6 class="fw-bold mb-0 text-pink"><i class="bi bi-receipt me-1"></i> 10 Transaksi Terakhir</h6>
    </div>
    <div class="table-responsive p-3">
        <table class="table table-pink align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Transaksi</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Total</th>
                    <th>Bayar</th>
                    <th>Kembalian</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($recentList)): ?>
                    <?php foreach ($recentList as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($r['nomor_transaksi']) ?></td>
                            <td class="small"><?= e(format_tanggal($r['tanggal'], true)) ?></td>
                            <td><?= e($r['nama_pelanggan']) ?></td>
                            <td class="fw-semibold text-pink"><?= e(format_rupiah($r['total'])) ?></td>
                            <td class="small"><?= e(format_rupiah($r['bayar'])) ?></td>
                            <td class="small"><?= e(format_rupiah($r['kembalian'])) ?></td>
                            <td>
                                <span class="badge <?= $r['status'] === 'selesai' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                    <?= e(ucfirst($r['status'])) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <a href="<?= e(base_url('kasir/detail_transaksi.php?id=' . $r['id_transaksi'])) ?>" class="btn btn-sm btn-outline-pink">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$extraScripts = $posScripts;
require_once __DIR__ . '/../includes/footer.php';
?>

