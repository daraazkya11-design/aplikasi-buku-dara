<?php
/**
 * Service Transaksi Penjualan PinkBook Store
 * Mengelola pembuatan transaksi multi-item dan pembatalan transaksi secara atomik (PDO Transaction).
 */

/**
 * Membuat transaksi penjualan baru beserta detail_transaksi dan pengurangan stok buku.
 *
 * @param PDO   $pdo
 * @param int   $idUser
 * @param int   $idPelanggan
 * @param array $items Array of ['id_buku' => int, 'jumlah' => int]
 * @param float $bayar
 * @return array ['success' => bool, 'message' => string, 'id_transaksi' => int|null, 'nomor_transaksi' => string|null]
 */
function buat_transaksi($pdo, $idUser, $idPelanggan, $items, $bayar)
{
    if ($idPelanggan <= 0) {
        return ['success' => false, 'message' => 'Pelanggan wajib dipilih.'];
    }

    if (empty($items) || !is_array($items)) {
        return ['success' => false, 'message' => 'Minimal pilih 1 buku dalam keranjang transaksi.'];
    }

    // Gabungkan item dengan id_buku yang sama
    $merged = [];
    foreach ($items as $item) {
        $idBuku = (int) ($item['id_buku'] ?? 0);
        $jumlah = (int) ($item['jumlah'] ?? 0);
        if ($idBuku <= 0 || $jumlah <= 0) {
            return ['success' => false, 'message' => 'Jumlah pembelian buku harus angka lebih dari 0.'];
        }
        if (!isset($merged[$idBuku])) {
            $merged[$idBuku] = 0;
        }
        $merged[$idBuku] += $jumlah;
    }

    try {
        $pdo->beginTransaction();

        // Verifikasi pelanggan ada
        $stmtPel = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?');
        $stmtPel->execute([$idPelanggan]);
        if (!$stmtPel->fetch()) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Data pelanggan tidak valid.'];
        }

        $total = 0.0;
        $detailRows = [];

        $stmtBuku = $pdo->prepare('SELECT id_buku, judul_buku, harga, stok FROM buku WHERE id_buku = ? FOR UPDATE');
        foreach ($merged as $idBuku => $qty) {
            $stmtBuku->execute([$idBuku]);
            $buku = $stmtBuku->fetch();
            if (!$buku) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Buku dengan ID #' . $idBuku . ' tidak ditemukan.'];
            }

            $stokTersedia = (int) $buku['stok'];
            if ($qty > $stokTersedia) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'message' => 'Stok tidak cukup untuk buku "' . $buku['judul_buku'] . '" (tersedia: ' . $stokTersedia . ', diminta: ' . $qty . ').',
                ];
            }

            $harga = (float) $buku['harga'];
            $subtotal = $harga * $qty;
            $total += $subtotal;

            $detailRows[] = [
                'id_buku'  => $idBuku,
                'harga'    => $harga,
                'jumlah'   => $qty,
                'subtotal' => $subtotal,
            ];
        }

        if ($bayar < $total) {
            $pdo->rollBack();
            return [
                'success' => false,
                'message' => 'Jumlah pembayaran (' . format_rupiah($bayar) . ') kurang dari total belanja (' . format_rupiah($total) . ').',
            ];
        }

        $kembalian = $bayar - $total;
        $prefix = 'TRX' . date('Y');
        $nomorTransaksi = generate_kode($pdo, 'transaksi', 'nomor_transaksi', $prefix, 3);

        $stmtTrx = $pdo->prepare("
            INSERT INTO transaksi (nomor_transaksi, tanggal, id_pelanggan, id_user, total, bayar, kembalian, status)
            VALUES (?, NOW(), ?, ?, ?, ?, ?, 'selesai')
        ");
        $stmtTrx->execute([
            $nomorTransaksi,
            $idPelanggan,
            $idUser,
            $total,
            $bayar,
            $kembalian,
        ]);
        $idTransaksi = (int) $pdo->lastInsertId();

        $stmtDetail = $pdo->prepare('INSERT INTO detail_transaksi (id_transaksi, id_buku, harga, jumlah, subtotal) VALUES (?, ?, ?, ?, ?)');
        $stmtKurangiStok = $pdo->prepare('UPDATE buku SET stok = stok - ? WHERE id_buku = ? AND stok >= ?');

        foreach ($detailRows as $row) {
            $stmtDetail->execute([
                $idTransaksi,
                $row['id_buku'],
                $row['harga'],
                $row['jumlah'],
                $row['subtotal'],
            ]);

            $stmtKurangiStok->execute([$row['jumlah'], $row['id_buku'], $row['jumlah']]);
            if ($stmtKurangiStok->rowCount() === 0) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Gagal memperbarui stok buku (stok tidak mencukupi).'];
            }
        }

        $pdo->commit();

        return [
            'success'         => true,
            'message'         => 'Transaksi ' . $nomorTransaksi . ' berhasil disimpan! Kembalian: ' . format_rupiah($kembalian),
            'id_transaksi'    => $idTransaksi,
            'nomor_transaksi' => $nomorTransaksi,
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()];
    }
}

/**
 * Membatalkan transaksi dan mengembalikan stok buku.
 */
function batalkan_transaksi($pdo, $idTransaksi)
{
    try {
        $pdo->beginTransaction();

        $stmtTrx = $pdo->prepare('SELECT id_transaksi, nomor_transaksi, status FROM transaksi WHERE id_transaksi = ? FOR UPDATE');
        $stmtTrx->execute([$idTransaksi]);
        $trx = $stmtTrx->fetch();

        if (!$trx) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Data transaksi tidak ditemukan.'];
        }

        if ($trx['status'] === 'dibatalkan') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Transaksi ini sudah dibatalkan sebelumnya.'];
        }

        $stmtDetails = $pdo->prepare('SELECT id_buku, jumlah FROM detail_transaksi WHERE id_transaksi = ?');
        $stmtDetails->execute([$idTransaksi]);
        $details = $stmtDetails->fetchAll();

        $stmtRestore = $pdo->prepare('UPDATE buku SET stok = stok + ? WHERE id_buku = ?');
        foreach ($details as $d) {
            $stmtRestore->execute([(int) $d['jumlah'], (int) $d['id_buku']]);
        }

        $stmtCancel = $pdo->prepare("UPDATE transaksi SET status = 'dibatalkan' WHERE id_transaksi = ?");
        $stmtCancel->execute([$idTransaksi]);

        $pdo->commit();
        return ['success' => true, 'message' => 'Transaksi ' . $trx['nomor_transaksi'] . ' dibatalkan dan stok buku berhasil dikembalikan.'];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Gagal membatalkan transaksi: ' . $e->getMessage()];
    }
}

