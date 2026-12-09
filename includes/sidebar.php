<?php
/**
 * Sidebar Responsif Bertema Pink untuk Admin & Kasir
 */
$user = current_user();
$role = $user['role'] ?? 'kasir';
$activeMenu = $activeMenu ?? 'dashboard';
?>
<aside id="appSidebar" class="app-sidebar no-print">
    <div class="sidebar-brand justify-content-between">
        <a href="<?= e(base_url($role === 'admin' ? 'admin/dashboard.php' : 'kasir/dashboard.php')) ?>"
           class="d-flex align-items-center gap-2 text-white">
            <img src="<?= e(base_url('assets/images/logo.svg')) ?>" alt="Logo" width="38" height="38" class="rounded-3 bg-white p-1">
            <div>
                <div class="fw-bold lh-1">PinkBook Store</div>
                <small class="opacity-75" style="font-size: 0.72rem;">Panel <?= e(ucfirst($role)) ?></small>
            </div>
        </a>
        <button id="sidebarClose" type="button" class="btn btn-sm text-white d-lg-none" aria-label="Tutup Menu">
            <i class="bi bi-x-lg fs-5"></i>
        </button>
    </div>

    <nav class="sidebar-menu">
        <?php if ($role === 'admin'): ?>
            <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a href="<?= e(base_url('admin/buku/index.php')) ?>" class="sidebar-link <?= $activeMenu === 'buku' ? 'active' : '' ?>">
                <i class="bi bi-book-half"></i><span>Data Buku</span>
            </a>
            <a href="<?= e(base_url('admin/kategori/index.php')) ?>" class="sidebar-link <?= $activeMenu === 'kategori' ? 'active' : '' ?>">
                <i class="bi bi-tags"></i><span>Kategori</span>
            </a>
            <a href="<?= e(base_url('admin/pelanggan/index.php')) ?>" class="sidebar-link <?= $activeMenu === 'pelanggan' ? 'active' : '' ?>">
                <i class="bi bi-people"></i><span>Pelanggan</span>
            </a>
            <a href="<?= e(base_url('admin/transaksi/index.php')) ?>" class="sidebar-link <?= $activeMenu === 'transaksi' ? 'active' : '' ?>">
                <i class="bi bi-cart-check"></i><span>Transaksi Penjualan</span>
            </a>
            <a href="<?= e(base_url('admin/laporan/index.php')) ?>" class="sidebar-link <?= $activeMenu === 'laporan' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-bar-graph"></i><span>Laporan</span>
            </a>
            <a href="<?= e(base_url('admin/import_export/index.php')) ?>" class="sidebar-link <?= $activeMenu === 'import_export' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-spreadsheet"></i><span>Import / Export</span>
            </a>
            <a href="<?= e(base_url('admin/pengguna/index.php')) ?>" class="sidebar-link <?= $activeMenu === 'pengguna' ? 'active' : '' ?>">
                <i class="bi bi-person-badge"></i><span>Pengguna</span>
            </a>
        <?php else: ?>
            <a href="<?= e(base_url('kasir/dashboard.php')) ?>" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a href="<?= e(base_url('kasir/buku.php')) ?>" class="sidebar-link <?= $activeMenu === 'buku' ? 'active' : '' ?>">
                <i class="bi bi-book-half"></i><span>Data Buku</span>
            </a>
            <a href="<?= e(base_url('kasir/pelanggan.php')) ?>" class="sidebar-link <?= $activeMenu === 'pelanggan' ? 'active' : '' ?>">
                <i class="bi bi-people"></i><span>Pelanggan</span>
            </a>
            <a href="<?= e(base_url('kasir/transaksi.php')) ?>" class="sidebar-link <?= $activeMenu === 'transaksi' ? 'active' : '' ?>">
                <i class="bi bi-cart-check"></i><span>Transaksi Penjualan</span>
            </a>
            <a href="<?= e(base_url('kasir/laporan.php')) ?>" class="sidebar-link <?= $activeMenu === 'laporan' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-bar-graph"></i><span>Laporan Transaksi</span>
            </a>
        <?php endif; ?>

        <div class="sidebar-divider"></div>

        <a href="<?= e(base_url('index.php')) ?>" class="sidebar-link">
            <i class="bi bi-house-heart"></i><span>Halaman Utama</span>
        </a>
        <a href="<?= e(base_url('auth/logout.php')) ?>"
           class="sidebar-link btn-confirm-action"
           data-title="Keluar dari Aplikasi?"
           data-text="Sesi login Anda akan diakhiri."
           data-confirm="Ya, Logout">
            <i class="bi bi-box-arrow-right"></i><span>Logout</span>
        </a>
    </nav>
</aside>

