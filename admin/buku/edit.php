<?php
/**
 * Edit Data Buku (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

$idBuku = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM buku WHERE id_buku = ?');
$stmt->execute([$idBuku]);
$buku = $stmt->fetch();

if (!$buku) {
    set_flash('error', 'Tidak Ditemukan', 'Data buku tidak ditemukan.');
    redirect('admin/buku/index.php');
}

$kategoriList = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC')->fetchAll();

$errors = [];
$form = $buku;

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
        if (!ctype_digit((string) $form['tahun_terbit']) || (int) $form['tahun_terbit'] < 1901 || (int) $form['tahun_terbit'] > ((int) date('Y') + 1)) {
            $errors[] = 'Tahun terbit tidak valid.';
        }
        if ($form['id_kategori'] <= 0) $errors[] = 'Kategori wajib dipilih.';
        if (!is_numeric($form['harga']) || (float) $form['harga'] < 0) $errors[] = 'Harga harus berupa angka >= 0.';
        if (!ctype_digit((string) $form['stok'])) $errors[] = 'Stok harus berupa angka bulat >= 0.';

        if (empty($errors)) {
            $stmtDup = $pdo->prepare('SELECT id_buku FROM buku WHERE kode_buku = ? AND id_buku != ? LIMIT 1');
            $stmtDup->execute([$form['kode_buku'], $idBuku]);
            if ($stmtDup->fetch()) {
                $errors[] = 'Kode buku sudah digunakan oleh buku lain.';
            }
        }

        $fotoFilename = $buku['foto_buku'];
        if (empty($errors)) {
            $upload = upload_foto_buku($_FILES['foto_buku'] ?? null, $buku['foto_buku']);
            if (!$upload['success']) {
                $errors[] = $upload['error'];
            } else {
                $fotoFilename = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $stmtUpd = $pdo->prepare("
                UPDATE buku
                SET kode_buku = ?, judul_buku = ?, penulis = ?, penerbit = ?, tahun_terbit = ?, id_kategori = ?, harga = ?, stok = ?, foto_buku = ?
                WHERE id_buku = ?
            ");
            $stmtUpd->execute([
                $form['kode_buku'],
                $form['judul_buku'],
                $form['penulis'],
                $form['penerbit'],
                (int) $form['tahun_terbit'],
                $form['id_kategori'],
                (float) $form['harga'],
                (int) $form['stok'],
                $fotoFilename,
                $idBuku,
            ]);

            set_flash('success', 'Berhasil', 'Data buku berhasil diperbarui.');
            redirect('admin/buku/index.php');
        }
    }
}

$pageTitle = 'Edit Buku';
$pageTitleHeader = 'Edit Data Buku';
$activeMenu = 'buku';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Edit Buku: <?= e($buku['judul_buku']) ?></h4>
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
                <input type="text" name="kode_buku" class="form-control" value="<?= e($form['kode_buku']) ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-medium">Judul Buku <span class="text-danger">*</span></label>
                <input type="text" name="judul_buku" class="form-control" value="<?= e($form['judul_buku']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Penulis <span class="text-danger">*</span></label>
                <input type="text" name="penulis" class="form-control" value="<?= e($form['penulis']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Penerbit <span class="text-danger">*</span></label>
                <input type="text" name="penerbit" class="form-control" value="<?= e($form['penerbit']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-medium">Tahun Terbit <span class="text-danger">*</span></label>
                <input type="number" name="tahun_terbit" class="form-control" min="1901" max="<?= date('Y') + 1 ?>" value="<?= e($form['tahun_terbit']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-medium">Kategori <span class="text-danger">*</span></label>
                <select name="id_kategori" class="form-select" required>
                    <?php foreach ($kategoriList as $kat): ?>
                        <option value="<?= (int) $kat['id_kategori'] ?>" <?= (int) $form['id_kategori'] === (int) $kat['id_kategori'] ? 'selected' : '' ?>>
                            <?= e($kat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-medium">Harga (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="harga" class="form-control" min="0" step="100" value="<?= e((int) $form['harga']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-medium">Stok <span class="text-danger">*</span></label>
                <input type="number" name="stok" class="form-control" min="0" value="<?= e((int) $form['stok']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Ganti Foto Sampul (Opsional, JPG/PNG)</label>
                <input type="file" name="foto_buku" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="d-flex align-items-center gap-3">
                    <img src="<?= e(book_cover_url($buku['foto_buku'])) ?>" alt="Sampul Saat Ini" class="book-cover-thumb">
                    <small class="text-muted">Sampul saat ini</small>
                </div>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-pink px-4">
                <i class="bi bi-save me-1"></i> Simpan Perubahan
            </button>
            <a href="<?= e(base_url('admin/buku/index.php')) ?>" class="btn btn-light">Batal</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

