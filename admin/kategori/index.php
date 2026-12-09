<?php
/**
 * Manajemen Kategori Buku (Admin)
 * Mendukung Tambah, Edit, Hapus, dan Pencarian.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Token Tidak Valid', 'Silakan coba lagi.');
        redirect('admin/kategori/index.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $idKategori = (int) ($_POST['id_kategori'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($nama === '') {
            set_flash('error', 'Validasi Gagal', 'Nama kategori wajib diisi.');
            redirect('admin/kategori/index.php');
        }

        // Cek duplikasi nama kategori
        $stmtDup = $pdo->prepare('SELECT id_kategori FROM kategori WHERE nama_kategori = ? AND id_kategori != ? LIMIT 1');
        $stmtDup->execute([$nama, $action === 'update' ? $idKategori : 0]);
        if ($stmtDup->fetch()) {
            set_flash('error', 'Duplikasi Data', 'Nama kategori sudah terdaftar.');
            redirect('admin/kategori/index.php');
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)');
            $stmt->execute([$nama, $deskripsi]);
            set_flash('success', 'Berhasil', 'Data kategori berhasil ditambahkan.');
        } else {
            $stmt = $pdo->prepare('UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?');
            $stmt->execute([$nama, $deskripsi, $idKategori]);
            set_flash('success', 'Berhasil', 'Data kategori berhasil diubah.');
        }
        redirect('admin/kategori/index.php');
    }

    if ($action === 'delete') {
        $idKategori = (int) ($_POST['id_kategori'] ?? 0);
        $stmtCek = $pdo->prepare('SELECT COUNT(*) FROM buku WHERE id_kategori = ?');
        $stmtCek->execute([$idKategori]);

        if ((int) $stmtCek->fetchColumn() > 0) {
            set_flash('error', 'Tidak Dapat Dihapus', 'Kategori masih digunakan oleh data buku.');
        } else {
            $stmtDel = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ?');
            $stmtDel->execute([$idKategori]);
            set_flash('success', 'Berhasil', 'Data kategori berhasil dihapus.');
        }
        redirect('admin/kategori/index.php');
    }
}

$search = trim($_GET['q'] ?? '');
$sql = "
    SELECT k.*, COUNT(b.id_buku) AS jumlah_buku
    FROM kategori k
    LEFT JOIN buku b ON b.id_kategori = k.id_kategori
";
$params = [];
if ($search !== '') {
    $sql .= " WHERE k.nama_kategori LIKE ? OR k.deskripsi LIKE ?";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$sql .= " GROUP BY k.id_kategori ORDER BY k.id_kategori ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kategoriList = $stmt->fetchAll();

$pageTitle = 'Kategori Buku';
$pageTitleHeader = 'Manajemen Kategori Buku';
$activeMenu = 'kategori';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Kategori Buku</h4>
        <small class="text-muted">Kelola pengelompokan buku di PinkBook Store</small>
    </div>
    <button type="button" class="btn btn-pink" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
        <i class="bi bi-plus-circle me-1"></i> Tambah Kategori
    </button>
</div>

<div class="card-pink p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-pink"></i></span>
                <input type="text" name="q" class="form-control border-start-0" placeholder="Cari nama atau deskripsi kategori..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-pink">Cari</button>
            <?php if ($search !== ''): ?>
                <a href="<?= e(base_url('admin/kategori/index.php')) ?>" class="btn btn-outline-pink">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card-pink overflow-hidden">
    <div class="table-responsive p-3">
        <table class="table table-pink align-middle mb-0">
            <thead>
                <tr>
                    <th width="90">ID</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th width="130">Jumlah Buku</th>
                    <th width="150" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($kategoriList)): ?>
                    <?php foreach ($kategoriList as $row): ?>
                        <tr>
                            <td><span class="badge bg-pink-subtle">#<?= (int) $row['id_kategori'] ?></span></td>
                            <td class="fw-semibold"><?= e($row['nama_kategori']) ?></td>
                            <td class="text-muted small"><?= e($row['deskripsi'] ?: '-') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= (int) $row['jumlah_buku'] ?> Judul</span></td>
                            <td class="text-center">
                                <button type="button"
                                        class="btn btn-sm btn-outline-pink btn-edit-kategori"
                                        data-id="<?= (int) $row['id_kategori'] ?>"
                                        data-nama="<?= e($row['nama_kategori']) ?>"
                                        data-deskripsi="<?= e($row['deskripsi'] ?? '') ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditKategori"
                                        title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_kategori" value="<?= (int) $row['id_kategori'] ?>">
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger btn-confirm-action"
                                            data-title="Hapus Kategori?"
                                            data-text="Kategori <?= e($row['nama_kategori']) ?> akan dihapus permanen."
                                            data-confirm="Ya, Hapus"
                                            title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Data kategori tidak ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="modalTambahKategori" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header card-header-pink">
                <h5 class="modal-title fw-bold text-pink"><i class="bi bi-plus-circle me-1"></i> Tambah Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" name="nama_kategori" class="form-control" required maxlength="100" placeholder="Contoh: Sastra">
                </div>
                <div class="mb-0">
                    <label class="form-label fw-medium">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi singkat kategori..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-pink">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div class="modal fade" id="modalEditKategori" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id_kategori" id="editIdKategori">
            <div class="modal-header card-header-pink">
                <h5 class="modal-title fw-bold text-pink"><i class="bi bi-pencil-square me-1"></i> Edit Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" name="nama_kategori" id="editNamaKategori" class="form-control" required maxlength="100">
                </div>
                <div class="mb-0">
                    <label class="form-label fw-medium">Deskripsi</label>
                    <textarea name="deskripsi" id="editDeskripsiKategori" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-pink">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.querySelectorAll('.btn-edit-kategori').forEach(btn => {
    btn.addEventListener('click', function () {
        document.getElementById('editIdKategori').value = this.dataset.id;
        document.getElementById('editNamaKategori').value = this.dataset.nama;
        document.getElementById('editDeskripsiKategori').value = this.dataset.deskripsi;
    });
});
</script>
HTML;
require_once __DIR__ . '/../../includes/footer.php';
?>

