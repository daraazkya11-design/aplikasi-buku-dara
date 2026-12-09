<?php
/**
 * Edit Pengguna (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

$idUser = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT id_user, nama, username, email, role, status FROM users WHERE id_user = ?');
$stmt->execute([$idUser]);
$userEdit = $stmt->fetch();

if (!$userEdit) {
    set_flash('error', 'Tidak Ditemukan', 'Data pengguna tidak ditemukan.');
    redirect('admin/pengguna/index.php');
}

$errors = [];
$form = $userEdit;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $form['nama']     = trim($_POST['nama'] ?? '');
        $form['username'] = trim($_POST['username'] ?? '');
        $form['email']    = trim($_POST['email'] ?? '');
        $form['role']     = $_POST['role'] ?? 'kasir';
        $form['status']   = $_POST['status'] ?? 'aktif';
        $password         = $_POST['password'] ?? '';

        if ($form['nama'] === '') $errors[] = 'Nama lengkap wajib diisi.';
        if ($form['username'] === '' || !preg_match('/^[a-zA-Z0-9_]{3,50}$/', $form['username'])) {
            $errors[] = 'Username harus 3-50 karakter (huruf, angka, atau underscore).';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
        if ($password !== '' && strlen($password) < 6) $errors[] = 'Password baru minimal 6 karakter.';
        if (!in_array($form['role'], ['admin', 'kasir'], true)) $errors[] = 'Role tidak valid.';
        if (!in_array($form['status'], ['aktif', 'nonaktif'], true)) $errors[] = 'Status tidak valid.';

        if (empty($errors)) {
            $stmtDup = $pdo->prepare('SELECT id_user FROM users WHERE (username = ? OR email = ?) AND id_user != ? LIMIT 1');
            $stmtDup->execute([$form['username'], $form['email'], $idUser]);
            if ($stmtDup->fetch()) {
                $errors[] = 'Username atau email sudah digunakan oleh akun lain.';
            }
        }

        if (empty($errors)) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmtUpd = $pdo->prepare('UPDATE users SET nama = ?, username = ?, email = ?, password = ?, role = ?, status = ? WHERE id_user = ?');
                $stmtUpd->execute([$form['nama'], $form['username'], $form['email'], $hash, $form['role'], $form['status'], $idUser]);
            } else {
                $stmtUpd = $pdo->prepare('UPDATE users SET nama = ?, username = ?, email = ?, role = ?, status = ? WHERE id_user = ?');
                $stmtUpd->execute([$form['nama'], $form['username'], $form['email'], $form['role'], $form['status'], $idUser]);
            }
            set_flash('success', 'Berhasil', 'Data pengguna berhasil diperbarui.');
            redirect('admin/pengguna/index.php');
        }
    }
}

$pageTitle = 'Edit Pengguna';
$pageTitleHeader = 'Edit Data Pengguna';
$activeMenu = 'pengguna';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Edit Pengguna: <?= e($userEdit['nama']) ?></h4>
    <a href="<?= e(base_url('admin/pengguna/index.php')) ?>" class="btn btn-outline-pink">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card-pink p-4">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger rounded-4"><ul class="mb-0 small"><?php foreach ($errors as $err) echo '<li>' . e($err) . '</li>'; ?></ul></div>
    <?php endif; ?>

    <form method="POST">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" name="nama" class="form-control" value="<?= e($form['nama']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Username <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control" value="<?= e($form['username']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Password Baru (Kosongkan jika tidak diubah)</label>
                <input type="password" name="password" class="form-control" minlength="6" placeholder="Minimal 6 karakter">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Role <span class="text-danger">*</span></label>
                <select name="role" class="form-select" required>
                    <option value="kasir" <?= $form['role'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                    <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Status <span class="text-danger">*</span></label>
                <select name="status" class="form-select" required>
                    <option value="aktif" <?= $form['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $form['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-pink px-4"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
            <a href="<?= e(base_url('admin/pengguna/index.php')) ?>" class="btn btn-light">Batal</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

