<?php
/**
 * Data Buku (Admin)
 * Fitur: Pencarian, Filter Kategori, Pagination, Detail, Tambah, Edit, Hapus.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

// Proses Hapus Buku (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verify_csrf()) {
        set_flash('error', 'Token Tidak Valid', 'Silakan ulangi aksi Anda.');
        redirect('admin/buku/index.php');
    }

    $idBuku = (int) ($_POST['id_buku'] ?? 0);

    // Cek apakah buku pernah ada di detail_transaksi
    $stmtCek = $pdo->prepare('SELECT COUNT(*) FROM detail_transaksi WHERE id_buku = ?');
    $stmtCek->execute([$idBuku]);
    if ((int) $stmtCek->fetchColumn() > 0) {
        set_flash('error', 'Tidak Dapat Dihapus', 'Buku sudah tercatat dalam riwayat transaksi penjualan.');
        redirect('admin/buku/index.php');
    }

    $stmtBuku = $pdo->prepare('SELECT foto_buku FROM buku WHERE id_buku = ?');
    $stmtBuku->execute([$idBuku]);
    $bukuRow = $stmtBuku->fetch();

    if ($bukuRow) {
        $stmtDel = $pdo->prepare('DELETE FROM buku WHERE id_buku = ?');
        $stmtDel->execute([$idBuku]);
        if (!empty($bukuRow['foto_buku'])) {
            $path = __DIR__ . '/../../assets/uploads/' . basename($bukuRow['foto_buku']);
            if (file_exists($path)) {
                @unlink($path);
            }
        }
        set_flash('success', 'Berhasil', 'Data buku berhasil dihapus.');
    } else {
        set_flash('error', 'Tidak Ditemukan', 'Data buku tidak ditemukan.');
    }
    redirect('admin/buku/index.php');
}

$search = trim($_GET['q'] ?? '');
$filterKategori = (int) ($_GET['kategori'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;

$kategoriList = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC')->fetchAll();

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(b.kode_buku LIKE ? OR b.judul_buku LIKE ? OR b.penulis LIKE ? OR b.penerbit LIKE ?)';
    $like = "%{$search}%";
    array_push($params, $like, $like, $like, $like);
}
if ($filterKategori > 0) {
    $where[] = 'b.id_kategori = ?';
    $params[] = $filterKategori;
}
$whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM buku b {$whereSql}");
$stmtCount->execute($params);
$totalRows = (int) $stmtCount->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$sql = "
    SELECT b.*, k.nama_kategori
    FROM buku b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    {$whereSql}
    ORDER BY b.id_buku DESC
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bukuList = $stmt->fetchAll();

$pageTitle = 'Data Buku';
$pageTitleHeader = 'Manajemen Data Buku';
$activeMenu = 'buku';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Data Buku</h4>
        <small class="text-muted">Total <?= number_format($totalRows) ?> judul buku terdaftar</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('admin/import_export/index.php')) ?>" class="btn btn-outline-pink">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Import / Export
        </a>
        <a href="<?= e(base_url('admin/buku/tambah.php')) ?>" class="btn btn-pink">
            <i class="bi bi-plus-circle me-1"></i> Tambah Buku
        </a>
    </div>
</div>

<!-- Pencarian & Filter -->
<div class="card-pink p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-pink"></i></span>
                <input type="text" name="q" class="form-control border-start-0"
                       placeholder="Cari kode, judul, penulis, atau penerbit..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-4">
            <select name="kategori" class="form-select">
                <option value="0">-- Semua Kategori --</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= (int) $kat['id_kategori'] ?>" <?= $filterKategori === (int) $kat['id_kategori'] ? 'selected' : '' ?>>
                        <?= e($kat['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-pink flex-grow-1">Filter</button>
            <?php if ($search !== '' || $filterKategori > 0): ?>
                <a href="<?= e(base_url('admin/buku/index.php')) ?>" class="btn btn-outline-pink">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabel Buku -->
<div class="card-pink overflow-hidden">
    <div class="table-responsive p-3">
        <table class="table table-pink align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Foto</th>
                    <th>Kode</th>
                    <th>Judul Buku</th>
                    <th>Penulis</th>
                    <th>Penerbit</th>
                    <th>Tahun</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($bukuList)): ?>
                    <?php foreach ($bukuList as $row): ?>
                        <tr>
                            <td><span class="badge bg-pink-subtle">#<?= (int) $row['id_buku'] ?></span></td>
                            <td>
                                <img src="<?= e(book_cover_url($row['foto_buku'])) ?>" alt="<?= e($row['judul_buku']) ?>" class="book-cover-thumb">
                            </td>
                            <td class="fw-semibold"><?= e($row['kode_buku']) ?></td>
                            <td class="fw-semibold"><?= e($row['judul_buku']) ?></td>
                            <td><?= e($row['penulis']) ?></td>
                            <td class="small"><?= e($row['penerbit']) ?></td>
                            <td><?= e($row['tahun_terbit']) ?></td>
                            <td><span class="badge bg-pink-subtle"><?= e($row['nama_kategori']) ?></span></td>
                            <td class="fw-semibold text-pink text-nowrap"><?= e(format_rupiah($row['harga'])) ?></td>
                            <td>
                                <span class="badge <?= (int) $row['stok'] > 10 ? 'bg-success-subtle text-success' : ((int) $row['stok'] > 0 ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') ?>">
                                    <?= (int) $row['stok'] ?>
                                </span>
                            </td>
                            <td class="text-center text-nowrap">
                                <a href="<?= e(base_url('admin/buku/detail.php?id=' . $row['id_buku'])) ?>" class="btn btn-sm btn-outline-secondary" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="<?= e(base_url('admin/buku/edit.php?id=' . $row['id_buku'])) ?>" class="btn btn-sm btn-outline-pink" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <form method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_buku" value="<?= (int) $row['id_buku'] ?>">
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger btn-confirm-action"
                                            data-title="Hapus Buku?"
                                            data-text="Buku <?= e($row['judul_buku']) ?> akan dihapus."
                                            data-confirm="Ya, Hapus"
                                            title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="11" class="text-center text-muted py-4">Data buku tidak ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="px-3 pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">Halaman <?= $page ?> dari <?= $totalPages ?></small>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php
                        $qs = http_build_query([
                            'q' => $search,
                            'kategori' => $filterKategori,
                            'page' => $i,
                        ]);
                        ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e($qs) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

