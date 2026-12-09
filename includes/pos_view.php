<?php
/**
 * Komponen Tampilan POS Transaksi Penjualan (Digunakan oleh Admin & Kasir)
 */

$pelangganList = $pdo->query('SELECT id_pelanggan, kode_pelanggan, nama_pelanggan FROM pelanggan ORDER BY id_pelanggan ASC')->fetchAll();
$bukuTersedia = $pdo->query("
    SELECT b.id_buku, b.kode_buku, b.judul_buku, b.harga, b.stok, k.nama_kategori
    FROM buku b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE b.stok > 0
    ORDER BY b.judul_buku ASC
")->fetchAll();
?>

<form method="POST" id="posTransactionForm">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_transaction">

    <div class="row g-4">
        <!-- Kolom Kiri: Pilih Pelanggan & Tambah Buku -->
        <div class="col-lg-7">
            <div class="card-pink p-4 mb-4">
                <h6 class="fw-bold text-pink mb-3"><i class="bi bi-person-check me-1"></i> 1. Pilih Pelanggan</h6>
                <select name="id_pelanggan" id="idPelanggan" class="form-select" required>
                    <option value="">-- Pilih Pelanggan --</option>
                    <?php foreach ($pelangganList as $plg): ?>
                        <option value="<?= (int) $plg['id_pelanggan'] ?>" <?= (int) $plg['id_pelanggan'] === 1 ? 'selected' : '' ?>>
                            <?= e($plg['kode_pelanggan'] . ' - ' . $plg['nama_pelanggan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="card-pink p-4 mb-4">
                <h6 class="fw-bold text-pink mb-3"><i class="bi bi-book-half me-1"></i> 2. Tambah Buku ke Keranjang</h6>
                <div class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Pilih Buku</label>
                        <select id="selectBuku" class="form-select">
                            <option value="">-- Pilih Buku --</option>
                            <?php foreach ($bukuTersedia as $bk): ?>
                                <option value="<?= (int) $bk['id_buku'] ?>"
                                        data-kode="<?= e($bk['kode_buku']) ?>"
                                        data-judul="<?= e($bk['judul_buku']) ?>"
                                        data-harga="<?= e((float) $bk['harga']) ?>"
                                        data-stok="<?= (int) $bk['stok'] ?>">
                                    <?= e($bk['kode_buku'] . ' - ' . $bk['judul_buku'] . ' (' . format_rupiah($bk['harga']) . ' | Stok: ' . $bk['stok'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Harga Satuan</label>
                        <input type="text" id="previewHarga" class="form-control bg-light" readonly value="Rp 0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Jumlah</label>
                        <input type="number" id="inputJumlah" class="form-control" min="1" value="1">
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <small class="text-muted" id="infoStokBuku">Pilih buku untuk melihat stok tersedia.</small>
                    <button type="button" id="btnTambahKeranjang" class="btn btn-pink">
                        <i class="bi bi-plus-circle me-1"></i> Tambah ke Daftar
                    </button>
                </div>
            </div>

            <!-- Keranjang Belanja -->
            <div class="card-pink overflow-hidden">
                <div class="card-header-pink d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-pink"><i class="bi bi-cart3 me-1"></i> Daftar Buku Dibeli</h6>
                    <span class="badge bg-pink-subtle" id="cartCountBadge">0 Item</span>
                </div>
                <div class="table-responsive p-3">
                    <table class="table table-pink align-middle mb-0" id="cartTable">
                        <thead>
                            <tr>
                                <th>Buku</th>
                                <th>Harga</th>
                                <th width="110">Jumlah</th>
                                <th>Subtotal</th>
                                <th width="60">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="cartBody">
                            <tr id="emptyCartRow">
                                <td colspan="5" class="text-center text-muted py-4">Belum ada buku yang dipilih.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Ringkasan Pembayaran -->
        <div class="col-lg-5">
            <div class="card-pink p-4 sticky-top" style="top: 85px;">
                <h5 class="fw-bold text-pink mb-3"><i class="bi bi-cash-stack me-2"></i>Ringkasan Pembayaran</h5>

                <div class="p-3 rounded-4 bg-pink-soft-gradient border mb-3" style="border-color: var(--border-pink) !important;">
                    <div class="small text-muted">Total Belanja</div>
                    <div class="fs-2 fw-bold text-pink" id="displayTotal">Rp 0</div>
                </div>

                <div class="mb-3">
                    <label for="inputBayar" class="form-label fw-medium">Jumlah Bayar (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="bayar" id="inputBayar" class="form-control form-control-lg" min="0" step="500" placeholder="0" required>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <button type="button" class="btn btn-sm btn-outline-pink quick-pay" data-mode="exact">Uang Pas</button>
                        <button type="button" class="btn btn-sm btn-outline-pink quick-pay" data-amount="100000">Rp 100.000</button>
                        <button type="button" class="btn btn-sm btn-outline-pink quick-pay" data-amount="200000">Rp 200.000</button>
                        <button type="button" class="btn btn-sm btn-outline-pink quick-pay" data-amount="500000">Rp 500.000</button>
                    </div>
                </div>

                <div class="p-3 rounded-4 bg-light border mb-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-medium text-muted">Kembalian</span>
                        <span class="fs-4 fw-bold text-success" id="displayKembalian">Rp 0</span>
                    </div>
                </div>

                <div id="hiddenCartInputs"></div>

                <button type="submit" class="btn btn-pink btn-lg w-100 fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Transaksi
                </button>
            </div>
        </div>
    </div>
</form>

<?php
$posScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectBuku = document.getElementById('selectBuku');
    const previewHarga = document.getElementById('previewHarga');
    const inputJumlah = document.getElementById('inputJumlah');
    const infoStok = document.getElementById('infoStokBuku');
    const btnTambah = document.getElementById('btnTambahKeranjang');
    const cartBody = document.getElementById('cartBody');
    const cartCountBadge = document.getElementById('cartCountBadge');
    const displayTotal = document.getElementById('displayTotal');
    const inputBayar = document.getElementById('inputBayar');
    const displayKembalian = document.getElementById('displayKembalian');
    const hiddenCartInputs = document.getElementById('hiddenCartInputs');
    const posForm = document.getElementById('posTransactionForm');

    let cart = [];

    function showAlert(icon, title, text) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: icon, title: title, text: text, confirmButtonColor: '#FF69B4' });
        } else {
            alert(title + '\n' + text);
        }
    }

    selectBuku.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) {
            previewHarga.value = 'Rp 0';
            infoStok.textContent = 'Pilih buku untuk melihat stok tersedia.';
            return;
        }
        const harga = parseFloat(opt.dataset.harga || 0);
        const stok = parseInt(opt.dataset.stok || 0, 10);
        previewHarga.value = formatRupiahJS(harga);
        infoStok.textContent = 'Stok tersedia: ' + stok + ' eksemplar';
        inputJumlah.max = stok;
        if (parseInt(inputJumlah.value || 1, 10) > stok) {
            inputJumlah.value = stok;
        }
    });

    function getTotal() {
        return cart.reduce((sum, item) => sum + (item.harga * item.jumlah), 0);
    }

    function updateKembalian() {
        const total = getTotal();
        const bayar = parseFloat(inputBayar.value || 0);
        const kembali = bayar - total;
        if (bayar === 0 && total === 0) {
            displayKembalian.textContent = 'Rp 0';
            displayKembalian.className = 'fs-4 fw-bold text-success';
        } else if (kembali < 0) {
            displayKembalian.textContent = 'Kurang ' + formatRupiahJS(Math.abs(kembali));
            displayKembalian.className = 'fs-5 fw-bold text-danger';
        } else {
            displayKembalian.textContent = formatRupiahJS(kembali);
            displayKembalian.className = 'fs-4 fw-bold text-success';
        }
    }

    function renderCart() {
        cartBody.innerHTML = '';
        hiddenCartInputs.innerHTML = '';

        if (cart.length === 0) {
            cartBody.innerHTML = '<tr id="emptyCartRow"><td colspan="5" class="text-center text-muted py-4">Belum ada buku yang dipilih.</td></tr>';
        } else {
            cart.forEach((item, index) => {
                const subtotal = item.harga * item.jumlah;
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <div class="fw-semibold small">${item.judul}</div>
                        <small class="text-muted">${item.kode} (Stok: ${item.stok})</small>
                    </td>
                    <td class="text-nowrap small">${formatRupiahJS(item.harga)}</td>
                    <td>
                        <input type="number" class="form-control form-control-sm cart-qty-input"
                               data-index="${index}" min="1" max="${item.stok}" value="${item.jumlah}">
                    </td>
                    <td class="fw-semibold text-pink text-nowrap">${formatRupiahJS(subtotal)}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-cart" data-index="${index}">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                `;
                cartBody.appendChild(tr);

                const inId = document.createElement('input');
                inId.type = 'hidden';
                inId.name = `items[${index}][id_buku]`;
                inId.value = item.id_buku;

                const inQty = document.createElement('input');
                inQty.type = 'hidden';
                inQty.name = `items[${index}][jumlah]`;
                inQty.value = item.jumlah;

                hiddenCartInputs.appendChild(inId);
                hiddenCartInputs.appendChild(inQty);
            });
        }

        const totalQty = cart.reduce((s, i) => s + i.jumlah, 0);
        cartCountBadge.textContent = totalQty + ' Buku';
        displayTotal.textContent = formatRupiahJS(getTotal());
        updateKembalian();
    }

    btnTambah.addEventListener('click', function () {
        const opt = selectBuku.options[selectBuku.selectedIndex];
        if (!opt || !opt.value) {
            showAlert('warning', 'Pilih Buku', 'Silakan pilih buku terlebih dahulu.');
            return;
        }

        const idBuku = parseInt(opt.value, 10);
        const kode = opt.dataset.kode;
        const judul = opt.dataset.judul;
        const harga = parseFloat(opt.dataset.harga || 0);
        const stok = parseInt(opt.dataset.stok || 0, 10);
        const qty = parseInt(inputJumlah.value || 0, 10);

        if (qty <= 0 || isNaN(qty)) {
            showAlert('warning', 'Jumlah Tidak Valid', 'Masukkan jumlah pembelian minimal 1.');
            return;
        }

        const existing = cart.find(c => c.id_buku === idBuku);
        const newQty = existing ? existing.jumlah + qty : qty;

        if (newQty > stok) {
            showAlert('error', 'Stok Tidak Cukup', `Stok buku "${judul}" hanya tersisa ${stok} eksemplar.`);
            return;
        }

        if (existing) {
            existing.jumlah = newQty;
        } else {
            cart.push({ id_buku: idBuku, kode, judul, harga, stok, jumlah: qty });
        }

        selectBuku.value = '';
        previewHarga.value = 'Rp 0';
        inputJumlah.value = 1;
        infoStok.textContent = 'Pilih buku untuk melihat stok tersedia.';
        renderCart();
    });

    cartBody.addEventListener('change', function (e) {
        if (e.target.classList.contains('cart-qty-input')) {
            const idx = parseInt(e.target.dataset.index, 10);
            let val = parseInt(e.target.value || 1, 10);
            if (val <= 0 || isNaN(val)) val = 1;
            if (val > cart[idx].stok) {
                showAlert('error', 'Stok Tidak Cukup', `Stok maksimal untuk "${cart[idx].judul}" adalah ${cart[idx].stok}.`);
                val = cart[idx].stok;
            }
            cart[idx].jumlah = val;
            renderCart();
        }
    });

    cartBody.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-remove-cart');
        if (btn) {
            const idx = parseInt(btn.dataset.index, 10);
            cart.splice(idx, 1);
            renderCart();
        }
    });

    inputBayar.addEventListener('input', updateKembalian);

    document.querySelectorAll('.quick-pay').forEach(btn => {
        btn.addEventListener('click', function () {
            if (this.dataset.mode === 'exact') {
                inputBayar.value = Math.round(getTotal());
            } else {
                inputBayar.value = this.dataset.amount;
            }
            updateKembalian();
        });
    });

    posForm.addEventListener('submit', function (e) {
        if (cart.length === 0) {
            e.preventDefault();
            showAlert('warning', 'Keranjang Kosong', 'Tambahkan minimal 1 buku sebelum menyimpan transaksi.');
            return;
        }
        const total = getTotal();
        const bayar = parseFloat(inputBayar.value || 0);
        if (isNaN(bayar) || bayar < total) {
            e.preventDefault();
            showAlert('error', 'Pembayaran Kurang', 'Jumlah bayar harus minimal sebesar ' + formatRupiahJS(total));
            return;
        }
    });
});
</script>
HTML;
?>

