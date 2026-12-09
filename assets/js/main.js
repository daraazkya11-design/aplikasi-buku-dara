/**
 * PinkBook Store - JavaScript Global
 * Mengatur sidebar responsif, konfirmasi aksi, dan helper format Rupiah.
 */

document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarClose');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('show');
        if (backdrop) backdrop.classList.add('show');
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // Konfirmasi hapus/aksi sensitif menggunakan SweetAlert2 (dengan fallback confirm())
    document.querySelectorAll('.btn-confirm-action').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const title = el.dataset.title || 'Yakin ingin melanjutkan?';
            const text = el.dataset.text || 'Data yang diproses tidak dapat dikembalikan.';
            const confirmText = el.dataset.confirm || 'Ya, Lanjutkan';

            if (typeof Swal !== 'undefined') {
                e.preventDefault();
                const href = el.getAttribute('href');
                const form = el.closest('form');

                Swal.fire({
                    title: title,
                    text: text,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#FF69B4',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Batal'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        if (form) {
                            form.submit();
                        } else if (href) {
                            window.location.href = href;
                        }
                    }
                });
            } else {
                if (!window.confirm(title + '\n' + text)) {
                    e.preventDefault();
                }
            }
        });
    });
});

/**
 * Helper global format Rupiah di sisi client.
 */
function formatRupiahJS(angka) {
    const num = Math.round(Number(angka) || 0);
    return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

