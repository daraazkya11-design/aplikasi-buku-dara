<?php
/**
 * Tambah Data Pelanggan (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

$errors = [];
$form = [
    'kode_pelanggan' => generate_kode($pdo, 'pelanggan', 'kode_pelanggan', 'PLG', 3),
    'nama_pelanggan' => '',
    'no_telepon'     => '',
    'email'          => '',
    'alamat'         => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $result = simpan_pelanggan($pdo, $_POST);
        $form = $result['data'];
        if ($result['success']) {
            set_flash('success', 'Berhasil', 'Data pelanggan berhasil ditambahkan.');
            redirect('admin/pelanggan/index.php');
        } else {
            $errors = $result['errors'];
        }
    }
}

$pageTitle = 'Tambah Pelanggan';
$pageTitleHeader = 'Tambah Data Pelanggan';
$activeMenu = 'pelanggan';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Tambah Pelanggan</h4>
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
                <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label fw-medium">Alamat</label>
                <textarea name="alamat" class="form-control" rows="3"><?= e($form['alamat']) ?></textarea>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-pink px-4"><i class="bi bi-save me-1"></i> Simpan Pelanggan</button>
            <a href="<?= e(base_url('admin/pelanggan/index.php')) ?>" class="btn btn-light">Batal</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

