<?php
/**
 * Kumpulan fungsi pembantu (helpers) untuk PinkBook Store.
 */

/**
 * Sanitasi output HTML untuk mencegah XSS.
 */
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka menjadi mata uang Rupiah.
 */
function format_rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/**
 * Format tanggal Indonesia yang mudah dibaca.
 */
function format_tanggal($tanggal, $denganJam = false)
{
    if (empty($tanggal)) {
        return '-';
    }

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $timestamp = strtotime($tanggal);
    if ($timestamp === false) {
        return e($tanggal);
    }

    $tgl = date('d', $timestamp);
    $bln = $bulan[(int) date('n', $timestamp)];
    $thn = date('Y', $timestamp);

    $hasil = $tgl . ' ' . $bln . ' ' . $thn;
    if ($denganJam) {
        $hasil .= ' ' . date('H:i', $timestamp);
    }

    return $hasil;
}

/**
 * Menyimpan pesan notifikasi (flash message) ke session untuk SweetAlert2 / Bootstrap Alert.
 */
function set_flash($type, $title, $message)
{
    $_SESSION['flash'] = [
        'type'    => $type,    // success, error, warning, info
        'title'   => $title,
        'message' => $message,
    ];
}

/**
 * Mengambil lalu menghapus flash message dari session.
 */
function get_flash()
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Redirect ke path internal aplikasi.
 */
function redirect($path)
{
    header('Location: ' . base_url($path));
    exit;
}

/**
 * Membuat atau mengambil CSRF token di session.
 */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Field hidden CSRF token untuk form HTML.
 */
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memverifikasi CSRF token dari request POST.
 */
function verify_csrf()
{
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}

/**
 * Mengembalikan URL foto buku atau placeholder default jika kosong/tidak ada.
 */
function book_cover_url($filename)
{
    if (!empty($filename)) {
        $fullPath = __DIR__ . '/../assets/uploads/' . basename($filename);
        if (file_exists($fullPath)) {
            return base_url('assets/uploads/' . rawurlencode(basename($filename)));
        }
    }
    return base_url('assets/images/book-placeholder.svg');
}

/**
 * Generate kode unik otomatis berdasarkan tabel dan prefix.
 */
function generate_kode($pdo, $table, $column, $prefix, $padLength = 3)
{
    $allowedTables = [
        'buku'      => 'kode_buku',
        'pelanggan' => 'kode_pelanggan',
        'transaksi' => 'nomor_transaksi',
    ];

    if (!isset($allowedTables[$table]) || $allowedTables[$table] !== $column) {
        throw new InvalidArgumentException('Tabel atau kolom tidak valid.');
    }

    $stmt = $pdo->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE ? ORDER BY {$column} DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();

    $nextNumber = 1;
    if ($last) {
        $numericPart = preg_replace('/[^0-9]/', '', substr($last, strlen($prefix)));
        if ($numericPart !== '') {
            $nextNumber = ((int) $numericPart) + 1;
        }
    }

    return $prefix . str_pad((string) $nextNumber, $padLength, '0', STR_PAD_LEFT);
}

/**
 * Validasi upload foto buku (JPG/PNG maksimal 2MB).
 */
function upload_foto_buku($file, $oldFilename = null)
{
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => $oldFilename];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Terjadi kesalahan saat mengupload file gambar.'];
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        return ['success' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowedExt, true)) {
        return ['success' => false, 'error' => 'Format foto harus JPG, JPEG, atau PNG.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMime = ['image/jpeg', 'image/png'];
    if (!in_array($mime, $allowedMime, true)) {
        return ['success' => false, 'error' => 'Tipe file gambar tidak valid.'];
    }

    $uploadDir = __DIR__ . '/../assets/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newName = 'book_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $uploadDir . '/' . $newName;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => false, 'error' => 'Gagal menyimpan file foto ke server.'];
    }

    // Hapus foto lama jika ada
    if (!empty($oldFilename)) {
        $oldPath = $uploadDir . '/' . basename($oldFilename);
        if (file_exists($oldPath)) {
            @unlink($oldPath);
        }
    }

    return ['success' => true, 'filename' => $newName];
}

/**
 * Validasi dan simpan pelanggan baru ke tabel pelanggan.
 * Digunakan bersama oleh Admin dan Kasir agar aturan validasi konsisten.
 *
 * @param PDO   $pdo
 * @param array $input
 * @return array ['success' => bool, 'errors' => string[], 'data' => array]
 */
function simpan_pelanggan($pdo, $input)
{
    $data = [
        'kode_pelanggan' => strtoupper(trim($input['kode_pelanggan'] ?? '')),
        'nama_pelanggan' => trim($input['nama_pelanggan'] ?? ''),
        'no_telepon'     => trim($input['no_telepon'] ?? ''),
        'email'          => trim($input['email'] ?? ''),
        'alamat'         => trim($input['alamat'] ?? ''),
    ];

    $errors = [];
    if ($data['kode_pelanggan'] === '') {
        $errors[] = 'Kode pelanggan wajib diisi.';
    }
    if ($data['nama_pelanggan'] === '') {
        $errors[] = 'Nama pelanggan wajib diisi.';
    }
    if ($data['no_telepon'] === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $data['no_telepon'])) {
        $errors[] = 'Nomor telepon wajib diisi dengan format angka yang valid (8-20 karakter).';
    }
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }

    if (empty($errors)) {
        $stmtDup = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE kode_pelanggan = ? LIMIT 1');
        $stmtDup->execute([$data['kode_pelanggan']]);
        if ($stmtDup->fetch()) {
            $errors[] = 'Kode pelanggan "' . $data['kode_pelanggan'] . '" sudah terdaftar.';
        }
    }

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors, 'data' => $data];
    }

    $stmt = $pdo->prepare('INSERT INTO pelanggan (kode_pelanggan, nama_pelanggan, no_telepon, email, alamat) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([
        $data['kode_pelanggan'],
        $data['nama_pelanggan'],
        $data['no_telepon'],
        $data['email'] !== '' ? $data['email'] : null,
        $data['alamat'],
    ]);

    return ['success' => true, 'errors' => [], 'data' => $data];
}

