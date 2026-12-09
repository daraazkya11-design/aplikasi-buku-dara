<?php
/**
 * Komponen Tampilan Detail Transaksi & Struk Cetak (Admin & Kasir)
 */

$idTransaksi = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT t.*, p.kode_pelanggan, p.nama_pelanggan, p.no_telepon, p.alamat, u.nama AS nama_kasir
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN users u ON u.id_user = t.id_user
    WHERE t.id_transaksi = ?
");
$stmt->execute([$idTransaksi]);
$trx = $stmt->fetch();

if (!$trx) {
    set_flash('error', 'Tidak Ditemukan', 'Data transaksi tidak ditemukan.');
    redirect($backPath);
}

$stmtDetail = $pdo->prepare("
    SELECT dt.*, b.kode_buku, b.judul_buku, k.nama_kategori
    FROM detail_transaksi dt
    INNER JOIN buku b ON b.id_buku = dt.id_buku
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE dt.id_transaksi = ?
    ORDER BY dt.id_detail ASC
");
$stmtDetail->execute([$idTransaksi]);
$details = $stmtDetail->fetchAll();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 no-print">
    <div>
        <h4 class="fw-bold mb-0">Detail Transaksi: <?= e($trx['nomor_transaksi']) ?></h4>
        <small class="text-muted">Rincian pembelian buku dan status pembayaran</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" onclick="window.print()" class="btn btn-outline-pink">
            <i class="bi bi-printer me-1"></i> Cetak Struk
        </button>
        <?php if ($trx['status'] === 'selesai'): ?>
            <form method="POST" action="<?= e(base_url($cancelActionPath)) ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel_transaction">
                <input type="hidden" name="id_transaksi" value="<?= (int) $trx['id_transaksi'] ?>">
                <button type="submit"
                        class="btn btn-outline-danger btn-confirm-action"
                        data-title="Batalkan Transaksi?"
                        data-text="Status transaksi akan menjadi dibatalkan dan stok buku akan dikembalikan."
                        data-confirm="Ya, Batalkan">
                    <i class="bi bi-x-circle me-1"></i> Batalkan Transaksi
                </button>
            </form>
        <?php endif; ?>
        <a href="<?= e(base_url($backPath)) ?>" class="btn btn-pink">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<div class="card-pink p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start border-bottom pb-3 mb-4" style="border-color: var(--border-pink) !important;">
        <div class="d-flex align-items-center gap-3">
            <img src="<?= e(base_url('assets/images/logo.svg')) ?>" alt="Logo" width="48" height="48">
            <div>
                <h4 class="fw-bold text-pink mb-0">PinkBook Store</h4>
                <small class="text-muted"><?= e(APP_TAGLINE) ?></small>
            </div>
        </div>
        <div class="text-md-end mt-2 mt-md-0">
            <div class="fw-bold fs-5"><?= e($trx['nomor_transaksi']) ?></div>
            <div class="small text-muted"><?= e(format_tanggal($trx['tanggal'], true)) ?> WIB</div>
            <span class="badge <?= $trx['status'] === 'selesai' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> mt-1">
                Status: <?= e(ucfirst($trx['status'])) ?>
            </span>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="p-3 rounded-4 bg-pink-soft-gradient border" style="border-color: var(--border-pink) !important;">
                <div class="small text-muted fw-semibold mb-1">Data Pelanggan</div>
                <div class="fw-bold"><?= e($trx['nama_pelanggan']) ?> (<?= e($trx['kode_pelanggan']) ?>)</div>
                <div class="small text-muted">Telp: <?= e($trx['no_telepon']) ?></div>
                <div class="small text-muted"><?= e($trx['alamat'] ?: '-') ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="p-3 rounded-4 bg-pink-soft-gradient border" style="border-color: var(--border-pink) !important;">
                <div class="small text-muted fw-semibold mb-1">Informasi Kasir</div>
                <div class="fw-bold"><?= e($trx['nama_kasir']) ?></div>
                <div class="small text-muted">ID Transaksi: #<?= (int) $trx['id_transaksi'] ?></div>
            </div>
        </div>
    </div>

    <div class="table-responsive mb-4">
        <table class="table table-pink align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Kode</th>
                    <th>Judul Buku</th>
                    <th>Kategori</th>
                    <th class="text-end">Harga Satuan</th>
                    <th class="text-center">Jumlah</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php $totalItem = 0; foreach ($details as $i => $d): $totalItem += (int) $d['jumlah']; ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= e($d['kode_buku']) ?></td>
                        <td class="fw-semibold"><?= e($d['judul_buku']) ?></td>
                        <td><span class="badge bg-pink-subtle"><?= e($d['nama_kategori']) ?></span></td>
                        <td class="text-end"><?= e(format_rupiah($d['harga'])) ?></td>
                        <td class="text-center fw-semibold"><?= (int) $d['jumlah'] ?></td>
                        <td class="text-end fw-semibold text-pink"><?= e(format_rupiah($d['subtotal'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="row justify-content-end">
        <div class="col-md-5">
            <div class="p-3 rounded-4 bg-pink-soft-gradient border" style="border-color: var(--border-pink) !important;">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Total Item</span>
                    <span class="fw-semibold"><?= $totalItem ?> Buku</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Total Belanja</span>
                    <span class="fw-bold fs-5 text-pink"><?= e(format_rupiah($trx['total'])) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Jumlah Bayar</span>
                    <span class="fw-semibold"><?= e(format_rupiah($trx['bayar'])) ?></span>
                </div>
                <div class="d-flex justify-content-between pt-2 border-top" style="border-color: var(--border-pink) !important;">
                    <span class="fw-semibold">Kembalian</span>
                    <span class="fw-bold text-success"><?= e(format_rupiah($trx['kembalian'])) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

