<?php
/**
 * Lihat Data Buku (Kasir - Read Only)
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_role('kasir');

$search = trim($_GET['q'] ?? '');
$filterKategori = (int) ($_GET['kategori'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;

$kategoriList = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC')->fetchAll();

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(b.kode_buku LIKE ? OR b.judul_buku LIKE ? OR b.penulis LIKE ?)';
    $like = "%{$search}%";
    array_push($params, $like, $like, $like);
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

$stmt = $pdo->prepare("
    SELECT b.*, k.nama_kategori
    FROM buku b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    {$whereSql}
    ORDER BY b.judul_buku ASC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$bukuList = $stmt->fetchAll();

$pageTitle = 'Data Buku';
$pageTitleHeader = 'Katalog Data Buku (Kasir)';
$activeMenu = 'buku';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Katalog Buku</h4>
        <small class="text-muted">Cek harga dan ketersediaan stok buku</small>
    </div>
    <a href="<?= e(base_url('kasir/transaksi.php')) ?>" class="btn btn-pink">
        <i class="bi bi-cart-plus me-1"></i> Mulai Transaksi
    </a>
</div>

<div class="card-pink p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-pink"></i></span>
                <input type="text" name="q" class="form-control border-start-0" placeholder="Cari kode, judul, atau penulis..." value="<?= e($search) ?>">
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
                <a href="<?= e(base_url('kasir/buku.php')) ?>" class="btn btn-outline-pink">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card-pink overflow-hidden">
    <div class="table-responsive p-3">
        <table class="table table-pink align-middle mb-0">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Kode</th>
                    <th>Judul Buku</th>
                    <th>Penulis</th>
                    <th>Penerbit</th>
                    <th>Tahun</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($bukuList)): ?>
                    <?php foreach ($bukuList as $row): ?>
                        <tr>
                            <td><img src="<?= e(book_cover_url($row['foto_buku'])) ?>" alt="<?= e($row['judul_buku']) ?>" class="book-cover-thumb"></td>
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
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Buku tidak ditemukan.</td></tr>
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
                            <a class="page-link" href="?<?= e(http_build_query(['q' => $search, 'kategori' => $filterKategori, 'page' => $i])) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

