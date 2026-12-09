<?php
/**
 * Footer HTML & Inisialisasi Script Global + Notifikasi SweetAlert2
 */
$swalFlash = null;
if (!empty($_SESSION['_render_swal_flash'])) {
    $swalFlash = $_SESSION['_render_swal_flash'];
    unset($_SESSION['_render_swal_flash']);
} elseif (!empty($isStandalonePage)) {
    $swalFlash = get_flash();
}
?>
<?php if (empty($isStandalonePage)): ?>
        </main>
        <footer class="px-4 py-3 text-center text-muted small border-top bg-white no-print" style="border-color: var(--border-pink) !important;">
            &copy; <?= date('Y') ?> <strong class="text-pink">PinkBook Store</strong> &mdash; Sistem Penjualan Buku PHP Native &amp; MySQL.
        </footer>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= e(base_url('assets/js/main.js')) ?>"></script>

<?php if ($swalFlash): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: <?= json_encode($swalFlash['type']) ?>,
            title: <?= json_encode($swalFlash['title']) ?>,
            text: <?= json_encode($swalFlash['message']) ?>,
            confirmButtonColor: '#FF69B4'
        });
    }
});
</script>
<?php endif; ?>

<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>

