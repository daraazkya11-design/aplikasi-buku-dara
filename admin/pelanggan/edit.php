<?php
/**
 * Edit Data Pelanggan (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

$idPelanggan = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = ?');
$stmt->execute([$idPelanggan]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    set_flash('error', 'Tidak Ditemukan', 'Data pelanggan tidak ditemukan.');
    redirect('admin/pelanggan/index.php');
}

$errors = [];
$form = $pelanggan;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $form['kode_pelanggan'] = strtoupper(trim($_POST['kode_pelanggan'] ?? ''));
        $form['nama_pelanggan'] = trim($_POST['nama_pelanggan'] ?? '');
        $form['no_telepon']     = trim($_POST['no_telepon'] ?? '');
        $form['email']          = trim($_POST['email'] ?? '');
        $form['alamat']         = trim($_POST['alamat'] ?? '');

        if ($form['kode_pelanggan'] === '') $errors[] = 'Kode pelanggan wajib diisi.';
        if ($form['nama_pelanggan'] === '') $errors[] = 'Nama pelanggan wajib diisi.';
        if ($form['no_telepon'] === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $form['no_telepon'])) {
            $errors[] = 'Nomor telepon tidak valid.';
        }
        if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }

        if (empty($errors)) {
            $stmtDup = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE kode_pelanggan = ? AND id_pelanggan != ? LIMIT 1');
            $stmtDup->execute([$form['kode_pelanggan'], $idPelanggan]);
            if ($stmtDup->fetch()) {
                $errors[] = 'Kode pelanggan sudah digunakan.';
            }
        }

        if (empty($errors)) {
            $stmtUpd = $pdo->prepare('UPDATE pelanggan SET kode_pelanggan = ?, nama_pelanggan = ?, no_telepon = ?, email = ?, alamat = ? WHERE id_pelanggan = ?');
            $stmtUpd->execute([
                $form['kode_pelanggan'],
                $form['nama_pelanggan'],
                $form['no_telepon'],
                $form['email'] !== '' ? $form['email'] : null,
                $form['alamat'],
                $idPelanggan,
            ]);
            set_flash('success', 'Berhasil', 'Data pelanggan berhasil diperbarui.');
            redirect('admin/pelanggan/index.php');
        }
    }
}

$pageTitle = 'Edit Pelanggan';
$pageTitleHeader = 'Edit Data Pelanggan';
$activeMenu = 'pelanggan';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Edit Pelanggan: <?= e($pelanggan['nama_pelanggan']) ?></h4>
    <a href="<?= e(base_url('admin/pelanggan/index.php')) ?>" class="btn btn-outline-pink">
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
            <div class="col-md-4">
                <label class="form-label fw-medium">Kode Pelanggan <span class="text-danger">*</span></label>
                <input type="text" name="kode_pelanggan" class="form-control" value="<?= e($form['kode_pelanggan']) ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-medium">Nama Pelanggan <span class="text-danger">*</span></label>
                <input type="text" name="nama_pelanggan" class="form-control" value="<?= e($form['nama_pelanggan']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">No. Telepon <span class="text-danger">*</span></label>
                <input type="text" name="no_telepon" class="form-control" value="<?= e($form['no_telepon']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($form['email'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label fw-medium">Alamat</label>
                <textarea name="alamat" class="form-control" rows="3"><?= e($form['alamat'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-pink px-4"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
            <a href="<?= e(base_url('admin/pelanggan/index.php')) ?>" class="btn btn-light">Batal</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

