<?php
/**
 * Daftar Transaksi Penjualan (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/transaksi_service.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_transaction') {
    if (!verify_csrf()) {
        set_flash('error', 'Token Tidak Valid', 'Silakan ulangi aksi Anda.');
    } else {
        $res = batalkan_transaksi($pdo, (int) ($_POST['id_transaksi'] ?? 0));
        set_flash($res['success'] ? 'success' : 'error', $res['success'] ? 'Berhasil' : 'Gagal', $res['message']);
    }
    redirect('admin/transaksi/index.php');
}

$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(t.nomor_transaksi LIKE ? OR p.nama_pelanggan LIKE ? OR u.nama LIKE ?)';
    $like = "%{$search}%";
    array_push($params, $like, $like, $like);
}
if (in_array($statusFilter, ['selesai', 'dibatalkan'], true)) {
    $where[] = 't.status = ?';
    $params[] = $statusFilter;
}
$whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

$stmtCount = $pdo->prepare("
    SELECT COUNT(*)
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN users u ON u.id_user = t.id_user
    {$whereSql}
");
$stmtCount->execute($params);
$totalRows = (int) $stmtCount->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT t.*, p.nama_pelanggan, u.nama AS nama_kasir,
           COALESCE(SUM(dt.jumlah), 0) AS total_item
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN users u ON u.id_user = t.id_user
    LEFT JOIN detail_transaksi dt ON dt.id_transaksi = t.id_transaksi
    {$whereSql}
    GROUP BY t.id_transaksi
    ORDER BY t.tanggal DESC, t.id_transaksi DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$transaksiList = $stmt->fetchAll();

$pageTitle = 'Transaksi Penjualan';
$pageTitleHeader = 'Riwayat Transaksi Penjualan';
$activeMenu = 'transaksi';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Transaksi Penjualan</h4>
        <small class="text-muted">Total <?= number_format($totalRows) ?> transaksi tercatat</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(base_url('admin/import_export/export_pdf.php?type=transaksi')) ?>" class="btn btn-outline-pink" target="_blank">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
        </a>
        <a href="<?= e(base_url('admin/transaksi/tambah.php')) ?>" class="btn btn-pink">
            <i class="bi bi-cart-plus me-1"></i> Transaksi Baru
        </a>
    </div>
</div>

<div class="card-pink p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-pink"></i></span>
                <input type="text" name="q" class="form-control border-start-0" placeholder="Cari nomor transaksi, pelanggan, atau kasir..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">-- Semua Status --</option>
                <option value="selesai" <?= $statusFilter === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                <option value="dibatalkan" <?= $statusFilter === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-pink">Filter</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="<?= e(base_url('admin/transaksi/index.php')) ?>" class="btn btn-outline-pink">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card-pink overflow-hidden">
    <div class="table-responsive p-3">
        <table class="table table-pink align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Transaksi</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Kasir</th>
                    <th>Item</th>
                    <th>Total</th>
                    <th>Bayar</th>
                    <th>Kembalian</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($transaksiList)): ?>
                    <?php foreach ($transaksiList as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($row['nomor_transaksi']) ?></td>
                            <td class="small"><?= e(format_tanggal($row['tanggal'], true)) ?></td>
                            <td><?= e($row['nama_pelanggan']) ?></td>
                            <td class="small"><?= e($row['nama_kasir']) ?></td>
                            <td><span class="badge bg-pink-subtle"><?= (int) $row['total_item'] ?> buku</span></td>
                            <td class="fw-semibold text-pink text-nowrap"><?= e(format_rupiah($row['total'])) ?></td>
                            <td class="small text-nowrap"><?= e(format_rupiah($row['bayar'])) ?></td>
                            <td class="small text-nowrap"><?= e(format_rupiah($row['kembalian'])) ?></td>
                            <td>
                                <span class="badge <?= $row['status'] === 'selesai' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                    <?= e(ucfirst($row['status'])) ?>
                                </span>
                            </td>
                            <td class="text-center text-nowrap">
                                <a href="<?= e(base_url('admin/transaksi/detail.php?id=' . $row['id_transaksi'])) ?>" class="btn btn-sm btn-outline-pink" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if ($row['status'] === 'selesai'): ?>
                                    <form method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel_transaction">
                                        <input type="hidden" name="id_transaksi" value="<?= (int) $row['id_transaksi'] ?>">
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger btn-confirm-action"
                                                data-title="Batalkan Transaksi?"
                                                data-text="Stok buku pada transaksi <?= e($row['nomor_transaksi']) ?> akan dikembalikan."
                                                data-confirm="Ya, Batalkan"
                                                title="Batalkan Transaksi">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">Belum ada data transaksi.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="px-3 pb-3 d-flex justify-content-between align-items-center">
            <small class="text-muted">Halaman <?= $page ?> dari <?= $totalPages ?></small>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e(http_build_query(['q' => $search, 'status' => $statusFilter, 'page' => $i])) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

