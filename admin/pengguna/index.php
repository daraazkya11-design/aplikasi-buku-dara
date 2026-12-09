<?php
/**
 * Manajemen Pengguna (Admin)
 * Fitur: Tambah, Edit, Hapus, dan Reset Password.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Token Tidak Valid', 'Silakan ulangi aksi Anda.');
        redirect('admin/pengguna/index.php');
    }

    $action = $_POST['action'] ?? '';
    $idUser = (int) ($_POST['id_user'] ?? 0);

    if ($action === 'delete') {
        if ($idUser === (int) current_user()['id_user']) {
            set_flash('error', 'Aksi Ditolak', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
            redirect('admin/pengguna/index.php');
        }

        $stmtCek = $pdo->prepare('SELECT COUNT(*) FROM transaksi WHERE id_user = ?');
        $stmtCek->execute([$idUser]);
        if ((int) $stmtCek->fetchColumn() > 0) {
            set_flash('error', 'Tidak Dapat Dihapus', 'Pengguna memiliki riwayat transaksi. Ubah status menjadi nonaktif saja.');
            redirect('admin/pengguna/index.php');
        }

        $stmtDel = $pdo->prepare('DELETE FROM users WHERE id_user = ?');
        $stmtDel->execute([$idUser]);
        set_flash('success', 'Berhasil', 'Data pengguna berhasil dihapus.');
        redirect('admin/pengguna/index.php');
    }

    if ($action === 'reset_password') {
        $newPassword = $_POST['new_password'] ?? '';
        if (strlen($newPassword) < 6) {
            set_flash('error', 'Validasi Gagal', 'Password baru minimal 6 karakter.');
            redirect('admin/pengguna/index.php');
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmtUpd = $pdo->prepare('UPDATE users SET password = ? WHERE id_user = ?');
        $stmtUpd->execute([$hash, $idUser]);
        set_flash('success', 'Berhasil', 'Password pengguna berhasil direset.');
        redirect('admin/pengguna/index.php');
    }
}

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT id_user, nama, username, email, role, status, created_at FROM users';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE nama LIKE ? OR username LIKE ? OR email LIKE ?';
    $like = "%{$search}%";
    $params = [$like, $like, $like];
}
$sql .= ' ORDER BY id_user ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$usersList = $stmt->fetchAll();

$pageTitle = 'Pengguna';
$pageTitleHeader = 'Manajemen Pengguna';
$activeMenu = 'pengguna';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Data Pengguna</h4>
        <small class="text-muted">Kelola akun Admin dan Kasir PinkBook Store</small>
    </div>
    <a href="<?= e(base_url('admin/pengguna/tambah.php')) ?>" class="btn btn-pink">
        <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
    </a>
</div>

<div class="card-pink p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-pink"></i></span>
                <input type="text" name="q" class="form-control border-start-0" placeholder="Cari nama, username, atau email..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-pink">Cari</button>
            <?php if ($search !== ''): ?>
                <a href="<?= e(base_url('admin/pengguna/index.php')) ?>" class="btn btn-outline-pink">Reset</a>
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
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($usersList)): ?>
                    <?php foreach ($usersList as $u): ?>
                        <tr>
                            <td><span class="badge bg-pink-subtle">#<?= (int) $u['id_user'] ?></span></td>
                            <td class="fw-semibold"><?= e($u['nama']) ?></td>
                            <td><code><?= e($u['username']) ?></code></td>
                            <td><?= e($u['email']) ?></td>
                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'badge-pink' : 'bg-info-subtle text-info-emphasis' ?>">
                                    <?= e(ucfirst($u['role'])) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $u['status'] === 'aktif' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                    <?= e(ucfirst($u['status'])) ?>
                                </span>
                            </td>
                            <td class="text-center text-nowrap">
                                <button type="button"
                                        class="btn btn-sm btn-outline-warning btn-reset-pwd"
                                        data-id="<?= (int) $u['id_user'] ?>"
                                        data-nama="<?= e($u['nama']) ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalResetPassword"
                                        title="Reset Password">
                                    <i class="bi bi-key"></i>
                                </button>
                                <a href="<?= e(base_url('admin/pengguna/edit.php?id=' . $u['id_user'])) ?>" class="btn btn-sm btn-outline-pink" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <?php if ((int) $u['id_user'] !== (int) current_user()['id_user']): ?>
                                    <form method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_user" value="<?= (int) $u['id_user'] ?>">
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger btn-confirm-action"
                                                data-title="Hapus Pengguna?"
                                                data-text="Akun <?= e($u['nama']) ?> akan dihapus permanen."
                                                data-confirm="Ya, Hapus"
                                                title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Pengguna tidak ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Reset Password -->
<div class="modal fade" id="modalResetPassword" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="id_user" id="resetIdUser">
            <div class="modal-header card-header-pink">
                <h5 class="modal-title fw-bold text-pink"><i class="bi bi-key me-1"></i> Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">Masukkan password baru untuk pengguna: <strong id="resetNamaUser"></strong></p>
                <div class="mb-0">
                    <label class="form-label fw-medium">Password Baru (min. 6 karakter) <span class="text-danger">*</span></label>
                    <input type="password" name="new_password" class="form-control" minlength="6" required>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-pink">Simpan Password Baru</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.querySelectorAll('.btn-reset-pwd').forEach(btn => {
    btn.addEventListener('click', function () {
        document.getElementById('resetIdUser').value = this.dataset.id;
        document.getElementById('resetNamaUser').textContent = this.dataset.nama;
    });
});
</script>
HTML;
require_once __DIR__ . '/../../includes/footer.php';
?>

