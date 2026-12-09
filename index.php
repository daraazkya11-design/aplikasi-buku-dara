<?php
/**
 * Halaman Utama / Landing Page PinkBook Store (Sebelum Login)
 * Menampilkan hero, kategori buku, buku unggulan dari database, dan informasi toko.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$kategoriList = [];
$bukuUnggulan = [];
$totalBuku = 0;
$totalKategori = 0;

if ($pdo !== null) {
    $kategoriList = $pdo->query("
        SELECT k.*, COUNT(b.id_buku) AS jumlah_buku
        FROM kategori k
        LEFT JOIN buku b ON b.id_kategori = k.id_kategori
        GROUP BY k.id_kategori
        ORDER BY k.nama_kategori ASC
    ")->fetchAll();

    $bukuUnggulan = $pdo->query("
        SELECT b.*, k.nama_kategori
        FROM buku b
        INNER JOIN kategori k ON k.id_kategori = b.id_kategori
        ORDER BY b.id_buku DESC
        LIMIT 8
    ")->fetchAll();

    $totalBuku = (int) $pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn();
    $totalKategori = count($kategoriList);
}

$isLoggedIn = !empty($_SESSION['user']['id_user']);
$dashboardUrl = ($isLoggedIn && ($_SESSION['user']['role'] ?? '') === 'admin')
    ? base_url('admin/dashboard.php')
    : base_url('kasir/dashboard.php');

$pageTitle = 'Beranda';
$isStandalonePage = true;
require_once __DIR__ . '/includes/header.php';
?>

<!-- Navbar Landing Page -->
<nav class="navbar navbar-expand-lg sticky-top landing-navbar">
    <div class="container py-1">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-pink" href="#home">
            <img src="<?= e(base_url('assets/images/logo.svg')) ?>" alt="Logo PinkBook Store" width="38" height="38">
            <span>PinkBook Store</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="landingNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link fw-medium" href="#home">Home</a></li>
                <li class="nav-item"><a class="nav-link fw-medium" href="#kategori">Kategori</a></li>
                <li class="nav-item"><a class="nav-link fw-medium" href="#buku-unggulan">Buku Unggulan</a></li>
                <li class="nav-item"><a class="nav-link fw-medium" href="#tentang-kami">Tentang Kami</a></li>
                <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                    <?php if ($isLoggedIn): ?>
                        <a href="<?= e($dashboardUrl) ?>" class="btn btn-pink">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= e(base_url('auth/login.php')) ?>" class="btn btn-pink">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Login
                        </a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section id="home" class="hero-section">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-white text-pink px-3 py-2 rounded-pill shadow-sm mb-3 fw-semibold">
                    <i class="bi bi-stars me-1"></i> <?= e(APP_TAGLINE) ?>
                </span>
                <h1 class="display-5 fw-bold text-dark mb-3">
                    Temukan Buku Favoritmu
                </h1>
                <p class="lead text-dark opacity-75 mb-4">
                    PinkBook Store adalah toko buku modern yang menghadirkan koleksi novel, pendidikan,
                    komik, bisnis, teknologi, agama, hingga pengembangan diri dengan layanan cepat dan terpercaya.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e($isLoggedIn ? $dashboardUrl : base_url('auth/login.php')) ?>" class="btn btn-pink btn-lg px-4">
                        <i class="bi bi-box-arrow-in-right me-2"></i>
                        <?= $isLoggedIn ? 'Buka Dashboard' : 'Login Sekarang' ?>
                    </a>
                    <a href="#buku-unggulan" class="btn btn-outline-pink btn-lg px-4">
                        <i class="bi bi-book me-2"></i>Lihat Koleksi
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-card p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="stat-icon">
                            <i class="bi bi-book-half"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-pink">PinkBook Store</h5>
                            <small class="text-muted">Sistem Penjualan Buku Terintegrasi</small>
                        </div>
                    </div>
                    <div class="row g-3 text-center mt-1">
                        <div class="col-6">
                            <div class="p-3 rounded-4 bg-pink-soft-gradient border" style="border-color: var(--border-pink) !important;">
                                <div class="fs-3 fw-bold text-pink"><?= number_format($totalBuku) ?>+</div>
                                <div class="small text-muted">Judul Buku</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-4 bg-pink-soft-gradient border" style="border-color: var(--border-pink) !important;">
                                <div class="fs-3 fw-bold text-pink"><?= number_format($totalKategori) ?></div>
                                <div class="small text-muted">Kategori Pilihan</div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 p-3 rounded-4 bg-white border small text-muted" style="border-color: var(--border-pink) !important;">
                        <i class="bi bi-check-circle-fill text-pink me-1"></i>
                        Mendukung transaksi kasir real-time, pemantauan stok otomatis, serta laporan Excel &amp; PDF.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Kategori Buku -->
<section id="kategori" class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-4">
            <span class="badge bg-pink-subtle mb-2">Jelajahi Topik</span>
            <h2 class="fw-bold">Kategori Buku</h2>
            <p class="text-muted">Pilihan kategori terbaik yang tersedia di PinkBook Store</p>
        </div>

        <?php if (!empty($kategoriList)): ?>
            <div class="row g-3 justify-content-center">
                <?php
                $icons = [
                    'Novel' => 'bi-journal-richtext',
                    'Pendidikan' => 'bi-mortarboard',
                    'Komik' => 'bi-chat-square-quote',
                    'Bisnis' => 'bi-briefcase',
                    'Teknologi' => 'bi-laptop',
                    'Agama' => 'bi-moon-stars',
                    'Pengembangan Diri' => 'bi-lightbulb',
                ];
                foreach ($kategoriList as $kat):
                    $icon = $icons[$kat['nama_kategori']] ?? 'bi-bookmark-heart';
                ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card-pink card-pink-hover p-3 h-100 text-center">
                            <div class="stat-icon mx-auto mb-3">
                                <i class="bi <?= e($icon) ?>"></i>
                            </div>
                            <h6 class="fw-semibold mb-1"><?= e($kat['nama_kategori']) ?></h6>
                            <p class="small text-muted mb-2"><?= e($kat['deskripsi'] ?: 'Koleksi buku pilihan.') ?></p>
                            <span class="badge bg-pink-subtle"><?= (int) $kat['jumlah_buku'] ?> Buku</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-warning text-center rounded-4">
                Data kategori belum tersedia. Silakan import file <code>database.sql</code> terlebih dahulu.
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Buku Unggulan -->
<section id="buku-unggulan" class="py-5 bg-pink-soft-gradient">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <span class="badge bg-pink-subtle mb-2">Rekomendasi</span>
                <h2 class="fw-bold mb-0">Buku Unggulan</h2>
                <p class="text-muted mb-0">Koleksi buku terbaru dan terpopuler di toko kami</p>
            </div>
            <a href="<?= e(base_url('auth/login.php')) ?>" class="btn btn-outline-pink btn-sm">
                <i class="bi bi-cart-plus me-1"></i> Kelola &amp; Transaksi
            </a>
        </div>

        <?php if (!empty($bukuUnggulan)): ?>
            <div class="row g-4">
                <?php foreach ($bukuUnggulan as $b): ?>
                    <div class="col-sm-6 col-md-4 col-lg-3">
                        <div class="card-pink card-pink-hover h-100 d-flex flex-column overflow-hidden">
                            <img src="<?= e(book_cover_url($b['foto_buku'])) ?>" alt="<?= e($b['judul_buku']) ?>" class="landing-book-img">
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-pink-subtle small"><?= e($b['nama_kategori']) ?></span>
                                    <small class="text-muted"><?= e($b['tahun_terbit']) ?></small>
                                </div>
                                <h6 class="fw-semibold mb-1"><?= e($b['judul_buku']) ?></h6>
                                <p class="small text-muted mb-3"><?= e($b['penulis']) ?></p>
                                <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: var(--border-pink) !important;">
                                    <span class="fw-bold text-pink"><?= e(format_rupiah($b['harga'])) ?></span>
                                    <span class="small <?= (int) $b['stok'] > 0 ? 'text-success' : 'text-danger' ?>">
                                        Stok: <?= (int) $b['stok'] ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center rounded-4">
                Belum ada data buku yang ditampilkan. Pastikan database <code>db_pinkbook</code> sudah aktif.
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Tentang Kami & Informasi Toko -->
<section id="tentang-kami" class="py-5 bg-white">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6">
                <span class="badge bg-pink-subtle mb-2">Tentang Kami</span>
                <h2 class="fw-bold mb-3">Mengapa Memilih PinkBook Store?</h2>
                <p class="text-muted">
                    Kami percaya membaca adalah jendela masa depan. PinkBook Store menyediakan buku berkualitas
                    dengan proses transaksi cepat, pencatatan stok otomatis, dan pelayanan ramah untuk setiap pembaca.
                </p>
                <div class="row g-3 mt-2">
                    <div class="col-sm-6">
                        <div class="p-3 rounded-4 bg-pink-soft-gradient border" style="border-color: var(--border-pink) !important;">
                            <i class="bi bi-patch-check-fill text-pink fs-4"></i>
                            <h6 class="fw-semibold mt-2 mb-1">100% Buku Original</h6>
                            <small class="text-muted">Langsung dari penerbit resmi terpercaya.</small>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-4 bg-pink-soft-gradient border" style="border-color: var(--border-pink) !important;">
                            <i class="bi bi-lightning-charge-fill text-pink fs-4"></i>
                            <h6 class="fw-semibold mt-2 mb-1">Kasir Cepat &amp; Akurat</h6>
                            <small class="text-muted">Perhitungan total, kembalian, dan stok otomatis.</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card-pink p-4 bg-pink-soft-gradient">
                    <h5 class="fw-bold text-pink mb-3"><i class="bi bi-shop me-2"></i>Informasi Toko</h5>
                    <ul class="list-unstyled mb-0 d-flex flex-column gap-3">
                        <li class="d-flex gap-3">
                            <i class="bi bi-geo-alt-fill text-pink fs-5"></i>
                            <div>
                                <div class="fw-semibold">Alamat Toko</div>
                                <small class="text-muted">Jl. Literasi Indah No. 88, Bandung, Jawa Barat</small>
                            </div>
                        </li>
                        <li class="d-flex gap-3">
                            <i class="bi bi-clock-fill text-pink fs-5"></i>
                            <div>
                                <div class="fw-semibold">Jam Operasional</div>
                                <small class="text-muted">Senin &ndash; Minggu, 09.00 &ndash; 21.00 WIB</small>
                            </div>
                        </li>
                        <li class="d-flex gap-3">
                            <i class="bi bi-envelope-heart-fill text-pink fs-5"></i>
                            <div>
                                <div class="fw-semibold">Kontak &amp; Layanan</div>
                                <small class="text-muted">halo@pinkbook.com &bull; (022) 8899-2026</small>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="py-4 text-white" style="background: linear-gradient(135deg, #FF69B4 0%, #E04393 100%);">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="fw-semibold">
            <i class="bi bi-book-half me-1"></i> PinkBook Store &mdash; <?= e(APP_TAGLINE) ?>
        </div>
        <div class="small opacity-90">
            &copy; <?= date('Y') ?> PinkBook Store. Dibangun dengan PHP Native &amp; MySQL.
        </div>
    </div>
</footer>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

