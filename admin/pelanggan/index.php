<?php
/**
 * Data Pelanggan (Admin)
 * Fitur: Tambah, Edit, Hapus, Detail, Pencarian, Pagination.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verify_csrf()) {
        set_flash('error', 'Token Tidak Valid', 'Silakan ulangi aksi Anda.');
        redirect('admin/pelanggan/index.php');
    }

    $idPelanggan = (int) ($_POST['id_pelanggan'] ?? 0);
    $stmtCek = $pdo->prepare('SELECT COUNT(*) FROM transaksi WHERE id_pelanggan = ?');
    $stmtCek->execute([$idPelanggan]);

    if ((int) $stmtCek->fetchColumn() > 0) {
        set_flash('error', 'Tidak Dapat Dihapus', 'Pelanggan masih memiliki riwayat transaksi.');
    } else {
        $stmtDel = $pdo->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?');
        $stmtDel->execute([$idPelanggan]);
        set_flash('success', 'Berhasil', 'Data pelanggan berhasil dihapus.');
    }
    redirect('admin/pelanggan/index.php');
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$whereSql = '';
$params = [];
if ($search !== '') {
    $whereSql = 'WHERE kode_pelanggan LIKE ? OR nama_pelanggan LIKE ? OR no_telepon LIKE ? OR email LIKE ?';
    $like = "%{$search}%";
    $params = [$like, $like, $like, $like];
}

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM pelanggan {$whereSql}");
$stmtCount->execute($params);
$totalRows = (int) $stmtCount->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT * FROM pelanggan {$whereSql} ORDER BY id_pelanggan DESC LIMIT {$perPage} OFFSET {$offset}");
$stmt->execute($params);
$pelangganList = $stmt->fetchAll();

$pageTitle = 'Data Pelanggan';
$pageTitleHeader = 'Manajemen Data Pelanggan';
$activeMenu = 'pelanggan';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Data Pelanggan</h4>
        <small class="text-muted">Total <?= number_format($totalRows) ?> pelanggan terdaftar</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(base_url('admin/import_export/export_pdf.php?type=pelanggan')) ?>" class="btn btn-outline-pink" target="_blank">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
        </a>
        <a href="<?= e(base_url('admin/pelanggan/tambah.php')) ?>" class="btn btn-pink">
            <i class="bi bi-person-plus me-1"></i> Tambah Pelanggan
        </a>
    </div>
</div>

<div class="card-pink p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-pink"></i></span>
                <input type="text" name="q" class="form-control border-start-0" placeholder="Cari kode, nama, telepon, atau email..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-pink">Cari</button>
            <?php if ($search !== ''): ?>
                <a href="<?= e(base_url('admin/pelanggan/index.php')) ?>" class="btn btn-outline-pink">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card-pink overflow-hidden">
    <div class="table-responsive p-3">
        <table class="table table-pink align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Kode</th>
                    <th>Nama Pelanggan</th>
                    <th>No. Telepon</th>
                    <th>Email</th>
                    <th>Alamat</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($pelangganList)): ?>
                    <?php foreach ($pelangganList as $row): ?>
                        <tr>
                            <td><span class="badge bg-pink-subtle">#<?= (int) $row['id_pelanggan'] ?></span></td>
                            <td class="fw-semibold"><?= e($row['kode_pelanggan']) ?></td>
                            <td class="fw-semibold"><?= e($row['nama_pelanggan']) ?></td>
                            <td><?= e($row['no_telepon']) ?></td>
                            <td class="small"><?= e($row['email'] ?: '-') ?></td>
                            <td class="small text-muted"><?= e($row['alamat'] ?: '-') ?></td>
                            <td class="text-center text-nowrap">
                                <a href="<?= e(base_url('admin/pelanggan/detail.php?id=' . $row['id_pelanggan'])) ?>" class="btn btn-sm btn-outline-secondary" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="<?= e(base_url('admin/pelanggan/edit.php?id=' . $row['id_pelanggan'])) ?>" class="btn btn-sm btn-outline-pink" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <form method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_pelanggan" value="<?= (int) $row['id_pelanggan'] ?>">
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger btn-confirm-action"
                                            data-title="Hapus Pelanggan?"
                                            data-text="Data <?= e($row['nama_pelanggan']) ?> akan dihapus."
                                            data-confirm="Ya, Hapus"
                                            title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Data pelanggan tidak ditemukan.</td></tr>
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
                            <a class="page-link" href="?<?= e(http_build_query(['q' => $search, 'page' => $i])) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

