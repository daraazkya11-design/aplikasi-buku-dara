<?php
/**
 * Form Transaksi Penjualan Baru (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/transaksi_service.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_transaction') {
    if (!verify_csrf()) {
        set_flash('error', 'Token Tidak Valid', 'Silakan ulangi transaksi.');
        redirect('admin/transaksi/tambah.php');
    }

    $idPelanggan = (int) ($_POST['id_pelanggan'] ?? 0);
    $items = $_POST['items'] ?? [];
    $bayar = (float) ($_POST['bayar'] ?? 0);

    $res = buat_transaksi($pdo, (int) current_user()['id_user'], $idPelanggan, $items, $bayar);
    if ($res['success']) {
        set_flash('success', 'Transaksi Berhasil', $res['message']);
        redirect('admin/transaksi/detail.php?id=' . $res['id_transaksi']);
    } else {
        set_flash('error', 'Transaksi Gagal', $res['message']);
        redirect('admin/transaksi/tambah.php');
    }
}

$pageTitle = 'Transaksi Baru';
$pageTitleHeader = 'Buat Transaksi Penjualan';
$activeMenu = 'transaksi';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Transaksi Penjualan Baru</h4>
        <small class="text-muted">Pilih pelanggan, tambahkan buku, dan proses pembayaran</small>
    </div>
    <a href="<?= e(base_url('admin/transaksi/index.php')) ?>" class="btn btn-outline-pink">
        <i class="bi bi-arrow-left me-1"></i> Daftar Transaksi
    </a>
</div>

<?php
require_once __DIR__ . '/../../includes/pos_view.php';
$extraScripts = $posScripts;
require_once __DIR__ . '/../../includes/footer.php';
?>

