<?php
/**
 * Tambah Data Buku (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

$kategoriList = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC')->fetchAll();

$errors = [];
$form = [
    'kode_buku'    => generate_kode($pdo, 'buku', 'kode_buku', 'BK', 3),
    'judul_buku'   => '',
    'penulis'      => '',
    'penerbit'     => '',
    'tahun_terbit' => date('Y'),
    'id_kategori'  => '',
    'harga'        => '',
    'stok'         => '10',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $form['kode_buku']    = strtoupper(trim($_POST['kode_buku'] ?? ''));
        $form['judul_buku']   = trim($_POST['judul_buku'] ?? '');
        $form['penulis']      = trim($_POST['penulis'] ?? '');
        $form['penerbit']     = trim($_POST['penerbit'] ?? '');
        $form['tahun_terbit'] = trim($_POST['tahun_terbit'] ?? '');
        $form['id_kategori']  = (int) ($_POST['id_kategori'] ?? 0);
        $form['harga']        = trim($_POST['harga'] ?? '');
        $form['stok']         = trim($_POST['stok'] ?? '');

        if ($form['kode_buku'] === '') $errors[] = 'Kode buku wajib diisi.';
        if ($form['judul_buku'] === '') $errors[] = 'Judul buku wajib diisi.';
        if ($form['penulis'] === '') $errors[] = 'Penulis wajib diisi.';
        if ($form['penerbit'] === '') $errors[] = 'Penerbit wajib diisi.';
        if (!ctype_digit($form['tahun_terbit']) || (int) $form['tahun_terbit'] < 1901 || (int) $form['tahun_terbit'] > ((int) date('Y') + 1)) {
            $errors[] = 'Tahun terbit harus berupa 4 digit tahun yang valid (1901 - ' . ((int) date('Y') + 1) . ').';
        }
        if ($form['id_kategori'] <= 0) $errors[] = 'Kategori buku wajib dipilih.';
        if (!is_numeric($form['harga']) || (float) $form['harga'] < 0) $errors[] = 'Harga harus berupa angka valid (>= 0).';
        if (!ctype_digit($form['stok'])) $errors[] = 'Stok harus berupa angka bulat (>= 0).';

        if (empty($errors)) {
            $stmtDup = $pdo->prepare('SELECT id_buku FROM buku WHERE kode_buku = ? LIMIT 1');
            $stmtDup->execute([$form['kode_buku']]);
            if ($stmtDup->fetch()) {
                $errors[] = 'Kode buku sudah digunakan. Gunakan kode lain.';
            }
        }

        $fotoFilename = null;
        if (empty($errors)) {
            $upload = upload_foto_buku($_FILES['foto_buku'] ?? null);
            if (!$upload['success']) {
                $errors[] = $upload['error'];
            } else {
                $fotoFilename = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("
                INSERT INTO buku (kode_buku, judul_buku, penulis, penerbit, tahun_terbit, id_kategori, harga, stok, foto_buku)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $form['kode_buku'],
                $form['judul_buku'],
                $form['penulis'],
                $form['penerbit'],
                (int) $form['tahun_terbit'],
                $form['id_kategori'],
                (float) $form['harga'],
                (int) $form['stok'],
                $fotoFilename,
            ]);

            set_flash('success', 'Berhasil', 'Data buku "' . $form['judul_buku'] . '" berhasil ditambahkan.');
            redirect('admin/buku/index.php');
        }
    }
}

$pageTitle = 'Tambah Buku';
$pageTitleHeader = 'Tambah Data Buku';
$activeMenu = 'buku';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Tambah Buku Baru</h4>
    <a href="<?= e(base_url('admin/buku/index.php')) ?>" class="btn btn-outline-pink">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card-pink p-4">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger rounded-4">
            <ul class="mb-0 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-medium">Kode Buku <span class="text-danger">*</span></label>
                <input type="text" name="kode_buku" class="form-control" value="<?= e($form['kode_buku']) ?>" required maxlength="30">
            </div>
            <div class="col-md-8">
                <label class="form-label fw-medium">Judul Buku <span class="text-danger">*</span></label>
                <input type="text" name="judul_buku" class="form-control" value="<?= e($form['judul_buku']) ?>" required maxlength="200">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Penulis <span class="text-danger">*</span></label>
                <input type="text" name="penulis" class="form-control" value="<?= e($form['penulis']) ?>" required maxlength="150">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Penerbit <span class="text-danger">*</span></label>
                <input type="text" name="penerbit" class="form-control" value="<?= e($form['penerbit']) ?>" required maxlength="150">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-medium">Tahun Terbit <span class="text-danger">*</span></label>
                <input type="number" name="tahun_terbit" class="form-control" min="1901" max="<?= date('Y') + 1 ?>" value="<?= e($form['tahun_terbit']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-medium">Kategori <span class="text-danger">*</span></label>
                <select name="id_kategori" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($kategoriList as $kat): ?>
                        <option value="<?= (int) $kat['id_kategori'] ?>" <?= (int) $form['id_kategori'] === (int) $kat['id_kategori'] ? 'selected' : '' ?>>
                            <?= e($kat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-medium">Harga (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="harga" class="form-control" min="0" step="100" value="<?= e($form['harga']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-medium">Stok <span class="text-danger">*</span></label>
                <input type="number" name="stok" class="form-control" min="0" value="<?= e($form['stok']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Foto Sampul (JPG/PNG, maks 2MB)</label>
                <input type="file" name="foto_buku" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-pink px-4">
                <i class="bi bi-save me-1"></i> Simpan Buku
            </button>
            <a href="<?= e(base_url('admin/buku/index.php')) ?>" class="btn btn-light">Batal</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

