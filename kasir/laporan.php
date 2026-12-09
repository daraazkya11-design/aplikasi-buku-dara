<?php
/**
 * Laporan Transaksi (Kasir)
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_role('kasir');

$pageTitle = 'Laporan Transaksi';
$pageTitleHeader = 'Laporan Transaksi Penjualan';
$activeMenu = 'laporan';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/laporan_view.php';
require_once __DIR__ . '/../includes/footer.php';

