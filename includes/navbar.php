<?php
/**
 * Navbar Atas Dashboard PinkBook Store
 */
$user = current_user();
$namaUser = $user['nama'] ?? 'Pengguna';
$roleUser = $user['role'] ?? 'kasir';

$parts = preg_split('/\s+/', trim($namaUser));
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
?>
<header class="app-navbar d-flex align-items-center justify-content-between gap-3 no-print">
    <div class="d-flex align-items-center gap-3">
        <button id="sidebarToggle" type="button" class="btn btn-outline-pink btn-sm d-lg-none" aria-label="Buka Menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="d-flex align-items-center gap-2 d-lg-none">
            <img src="<?= e(base_url('assets/images/logo.svg')) ?>" alt="PinkBook Store" width="28" height="28">
            <span class="fw-bold text-pink">PinkBook Store</span>
        </div>
        <div class="d-none d-lg-block">
            <h5 class="mb-0 fw-semibold text-pink"><?= e($pageTitleHeader ?? ($pageTitle ?? 'Dashboard')) ?></h5>
            <small class="text-muted">PinkBook Store &bull; <?= e(APP_TAGLINE) ?></small>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <div class="text-end d-none sm-block d-sm-block">
            <div class="fw-semibold small lh-sm"><?= e($namaUser) ?></div>
            <span class="badge bg-pink-subtle text-uppercase" style="font-size: 0.7rem;">
                <i class="bi bi-shield-check me-1"></i><?= e($roleUser) ?>
            </span>
        </div>
        <div class="user-avatar" title="<?= e($namaUser) ?>"><?= e($initials) ?></div>
        <a href="<?= e(base_url('auth/logout.php')) ?>"
           class="btn btn-outline-pink btn-sm btn-confirm-action"
           data-title="Logout Sekarang?"
           data-text="Anda akan keluar dari sistem PinkBook Store."
           data-confirm="Logout">
            <i class="bi bi-box-arrow-right me-1"></i><span class="d-none d-md-inline">Logout</span>
        </a>
    </div>
</header>

