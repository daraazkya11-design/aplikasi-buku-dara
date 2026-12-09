<?php
/**
 * Data Pelanggan (Kasir)
 * Menampilkan daftar pelanggan, pencarian, dan fitur Tambah Pelanggan baru.
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_role('kasir');

$errors = [];
$openTambahModal = false;
$form = [
    'kode_pelanggan' => generate_kode($pdo, 'pelanggan', 'kode_pelanggan', 'PLG', 3),
    'nama_pelanggan' => '',
    'no_telepon'     => '',
    'email'          => '',
    'alamat'         => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    if (!verify_csrf()) {
        set_flash('error', 'Token Tidak Valid', 'Silakan coba lagi.');
        redirect('kasir/pelanggan.php');
    }

    $result = simpan_pelanggan($pdo, $_POST);
    $form = $result['data'];
    if ($result['success']) {
        set_flash('success', 'Berhasil', 'Pelanggan "' . $form['nama_pelanggan'] . '" berhasil ditambahkan.');
        redirect('kasir/pelanggan.php');
    } else {
        $errors = $result['errors'];
        $openTambahModal = true;
    }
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
$pageTitleHeader = 'Daftar Pelanggan (Kasir)';
$activeMenu = 'pelanggan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Daftar Pelanggan</h4>
        <small class="text-muted">Total <?= number_format($totalRows) ?> pelanggan terdaftar untuk transaksi</small>
    </div>
    <a href="<?= e(base_url('kasir/transaksi.php')) ?>" class="btn btn-outline-pink">
        <i class="bi bi-cart-plus me-1"></i> Ke Transaksi Penjualan
    </a>
</div>

<!-- Area Pencarian & Tombol Tambah Pelanggan -->
<div class="card-pink p-3 mb-4">
    <div class="row g-2 align-items-center justify-content-between">
        <div class="col-lg-8">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-sm-7">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-pink"></i></span>
                        <input type="text" name="q" class="form-control border-start-0" placeholder="Cari kode, nama, telepon, atau email..." value="<?= e($search) ?>">
                    </div>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="submit" class="btn btn-pink">Cari</button>
                    <?php if ($search !== ''): ?>
                        <a href="<?= e(base_url('kasir/pelanggan.php')) ?>" class="btn btn-outline-pink">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <div class="col-lg-auto text-lg-end">
            <button type="button" class="btn btn-pink w-100 w-lg-auto" data-bs-toggle="modal" data-bs-target="#modalTambahPelanggan">
                <i class="bi bi-person-plus me-1"></i> + Tambah Pelanggan
            </button>
        </div>
    </div>
</div>

<!-- Tabel Daftar Pelanggan -->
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
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Data pelanggan tidak ditemukan.</td></tr>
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

<!-- Modal Tambah Pelanggan -->
<div class="modal fade" id="modalTambahPelanggan" tabindex="-1" aria-labelledby="modalTambahPelangganLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="POST" action="<?= e(base_url('kasir/pelanggan.php')) ?>" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

            <div class="modal-header card-header-pink">
                <h5 class="modal-title fw-bold text-pink" id="modalTambahPelangganLabel">
                    <i class="bi bi-person-plus-fill me-1"></i> Tambah Pelanggan Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger rounded-4 small">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="kode_pelanggan" class="form-label fw-medium">Kode Pelanggan <span class="text-danger">*</span></label>
                        <input type="text" id="kode_pelanggan" name="kode_pelanggan" class="form-control"
                               value="<?= e($form['kode_pelanggan']) ?>" required maxlength="30">
                    </div>
                    <div class="col-md-8">
                        <label for="nama_pelanggan" class="form-label fw-medium">Nama Pelanggan <span class="text-danger">*</span></label>
                        <input type="text" id="nama_pelanggan" name="nama_pelanggan" class="form-control"
                               value="<?= e($form['nama_pelanggan']) ?>" placeholder="Masukkan nama lengkap pembeli" required maxlength="120">
                    </div>
                    <div class="col-md-6">
                        <label for="no_telepon" class="form-label fw-medium">No. Telepon <span class="text-danger">*</span></label>
                        <input type="text" id="no_telepon" name="no_telepon" class="form-control"
                               value="<?= e($form['no_telepon']) ?>" placeholder="Contoh: 081234567890" required maxlength="25">
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label fw-medium">Email</label>
                        <input type="email" id="email" name="email" class="form-control"
                               value="<?= e($form['email']) ?>" placeholder="Contoh: pembeli@email.com" maxlength="100">
                    </div>
                    <div class="col-12">
                        <label for="alamat" class="form-label fw-medium">Alamat</label>
                        <textarea id="alamat" name="alamat" class="form-control" rows="3"
                                  placeholder="Masukkan alamat lengkap pelanggan..."><?= e($form['alamat']) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-0 px-4 pb-4">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-pink px-4">
                    <i class="bi bi-save me-1"></i> Simpan Pelanggan
                </button>
            </div>
        </form>
    </div>
</div>

<?php
if ($openTambahModal) {
    $extraScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalTambahPelanggan');
    if (modalEl && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(modalEl).show();
    }
});
</script>
HTML;
}
require_once __DIR__ . '/../includes/footer.php';
?>
