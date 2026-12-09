<?php
/**
 * Detail Transaksi Penjualan (Kasir)
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_role('kasir');

$pageTitle = 'Detail Transaksi';
$pageTitleHeader = 'Detail Transaksi Penjualan';
$activeMenu = 'transaksi';
$backPath = 'kasir/transaksi.php';
$cancelActionPath = 'kasir/transaksi.php';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/detail_transaksi_view.php';
require_once __DIR__ . '/../includes/footer.php';

