<?php
/**
 * Detail Transaksi Penjualan (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

$pageTitle = 'Detail Transaksi';
$pageTitleHeader = 'Detail Transaksi Penjualan';
$activeMenu = 'transaksi';
$backPath = 'admin/transaksi/index.php';
$cancelActionPath = 'admin/transaksi/index.php';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/detail_transaksi_view.php';
require_once __DIR__ . '/../../includes/footer.php';

